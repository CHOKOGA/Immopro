<?php

namespace App\Services\Legal;

use App\Events\Legal\LegalOpinionIssued;
use App\Events\Legal\ReviewAssigned;
use App\Events\Legal\SlaBreached;
use App\Models\LegalOpinion;
use App\Models\LegalReviewQueue;
use App\Models\Property;
use App\Models\ReviewerPerformanceMetrics;
use App\Models\User;
use App\Services\Document\ComplianceService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service principal du workflow juridique.
 * Orchestre la file de validation, les assignations, les avis et les SLA.
 */
class LegalWorkflowService
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly ComplianceService   $complianceService,
    ) {}

    // =========================================================================
    // SOUMISSION À LA FILE
    // =========================================================================

    /**
     * Soumet un bien à la file de validation juridique.
     * Vérifie la complétude du dossier et crée l'entrée de file.
     *
     * @throws ValidationException
     */
    public function submitForReview(Property $property, User $submitter): LegalReviewQueue
    {
        // Vérification : le bien doit être en statut draft ou revision
        if (! in_array($property->status, ['draft', 'revision'])) {
            throw ValidationException::withMessages([
                'status' => "Seuls les biens en brouillon ou en révision peuvent être soumis.",
            ]);
        }

        // Vérification : score de conformité documentaire minimum
        $compliance = $this->complianceService->getReport($property);
        if ($compliance['score'] < 60) {
            throw ValidationException::withMessages([
                'compliance' => "Le dossier est incomplet ({$compliance['score']}%). Score minimum requis : 60%.",
                'missing'    => $compliance['missing_documents'],
            ]);
        }

        return DB::transaction(function () use ($property, $submitter) {
            // Fermer les entrées précédentes si re-soumission
            $previousRound = LegalReviewQueue::where('property_id', $property->id)
                ->whereNotIn('status', [LegalReviewQueue::STATUS_COMPLETED])
                ->count();

            $review = LegalReviewQueue::create([
                'property_id'  => $property->id,
                'submitted_at' => now(),
                'sla_deadline' => now()->addHours(24),
                'status'       => LegalReviewQueue::STATUS_QUEUED,
                'review_round' => $previousRound + 1,
            ]);

            // Transition d'état du bien
            $property->transitionTo('pending_review', $submitter);

            // Assignation automatique au conseiller le moins chargé
            $reviewer = $this->findAvailableReviewer();
            if ($reviewer) {
                $this->assignTo($review, $reviewer, $submitter);
            }

            // Notifications
            $this->notificationService->sendSubmissionConfirmation($property, $submitter);
            if ($reviewer) {
                $this->notificationService->sendReviewAssignment($property, $reviewer);
            }

            return $review;
        });
    }

    // =========================================================================
    // ASSIGNATION
    // =========================================================================

    /**
     * Assigne manuellement un dossier à un conseiller juridique (admin).
     *
     * @throws ValidationException
     */
    public function assignTo(LegalReviewQueue $review, User $reviewer, User $assignedBy): void
    {
        if (! $reviewer->hasAnyRole(['legal', 'admin'])) {
            throw ValidationException::withMessages([
                'reviewer' => 'Seul un conseiller juridique peut être assigné.',
            ]);
        }

        $review->assignTo($reviewer, $assignedBy);

        event(new ReviewAssigned($review, $reviewer));
        $this->notificationService->sendReviewAssignment($review->property, $reviewer);
    }

    /**
     * Réassigne un dossier (si SLA dépassé ou conseiller indisponible).
     */
    public function reassign(LegalReviewQueue $review, User $newReviewer, User $admin): void
    {
        $previousReviewer = $review->assignedReviewer;

        $review->update([
            'assigned_to' => $newReviewer->id,
            'assigned_by' => $admin->id,
            'status'      => LegalReviewQueue::STATUS_REASSIGNED,
        ]);

        // Notifier l'ancien et le nouveau conseiller
        if ($previousReviewer) {
            $this->notificationService->sendReassignmentNotice($review->property, $previousReviewer, 'removed');
        }
        $this->notificationService->sendReassignmentNotice($review->property, $newReviewer, 'assigned');
    }

    /**
     * Trouve le conseiller juridique le moins chargé (load balancing).
     */
    public function findAvailableReviewer(): ?User
    {
        return User::role('legal')
            ->where('is_active', true)
            ->withCount([
                'assignedReviews' => fn($q) => $q->whereIn('status', [
                    LegalReviewQueue::STATUS_ASSIGNED,
                    LegalReviewQueue::STATUS_IN_REVIEW,
                ]),
            ])
            ->orderBy('assigned_reviews_count')
            ->first();
    }

    // =========================================================================
    // ÉMISSION D'UN AVIS
    // =========================================================================

    /**
     * Enregistre l'avis juridique structuré du conseiller.
     * Déclenche la transition d'état du bien selon le verdict.
     *
     * @throws ValidationException
     */
    public function issueOpinion(
        LegalReviewQueue $review,
        User             $reviewer,
        array            $opinionData
    ): LegalOpinion {
        // Vérifier que le conseiller est bien celui assigné
        if ($review->assigned_to !== $reviewer->id && ! $reviewer->hasRole('admin')) {
            throw ValidationException::withMessages([
                'reviewer' => 'Vous n\'êtes pas le conseiller assigné à ce dossier.',
            ]);
        }

        $this->validateOpinionData($opinionData);

        return DB::transaction(function () use ($review, $reviewer, $opinionData) {
            // Marquer la révision comme démarrée si ce n'est pas fait
            if ($review->status === LegalReviewQueue::STATUS_ASSIGNED) {
                $review->startReview();
            }

            // Créer l'avis
            $opinion = LegalOpinion::create([
                'review_queue_id'      => $review->id,
                'property_id'          => $review->property_id,
                'reviewer_id'          => $reviewer->id,
                'verdict'              => $opinionData['verdict'],
                'summary'              => $opinionData['summary'],
                'document_reviews'     => $opinionData['document_reviews'] ?? [],
                'legal_risks'          => $opinionData['legal_risks'] ?? null,
                'required_corrections' => $opinionData['required_corrections'] ?? null,
                'public_comment'       => $opinionData['public_comment'] ?? null,
                'private_notes'        => $opinionData['private_notes'] ?? null,
                'checklist'            => $opinionData['checklist'] ?? null,
                'confidence_score'     => $opinionData['confidence_score'] ?? null,
                'issued_at'            => now(),
            ]);

            // Compléter la révision et calculer la durée
            $review->complete();

            // Transition d'état du bien selon le verdict
            $this->applyVerdict($review->property, $reviewer, $opinion);

            // Mettre à jour les métriques du conseiller
            $this->updateReviewerMetrics($reviewer, $review);

            // Notification au propriétaire
            $this->notificationService->sendOpinionNotification($review->property, $opinion);

            event(new LegalOpinionIssued($opinion));

            return $opinion;
        });
    }

    // =========================================================================
    // MONITORING SLA (appelé par le Scheduler)
    // =========================================================================

    /**
     * Vérifie les SLA et envoie les alertes appropriées.
     * Appelé toutes les 30 minutes par le scheduler Laravel.
     */
    public function monitorSla(): void
    {
        // 1. Alerte 20h : SLA approche (4h restantes, alerte non encore envoyée)
        $urgentReviews = LegalReviewQueue::urgent()
            ->whereNull('alert_sent_at')
            ->with(['property', 'assignedReviewer'])
            ->get();

        foreach ($urgentReviews as $review) {
            $this->sendSlaWarning($review);
        }

        // 2. SLA dépassé : notifier admin et marquer
        $breachedReviews = LegalReviewQueue::breached()
            ->with(['property', 'assignedReviewer'])
            ->get();

        foreach ($breachedReviews as $review) {
            $this->handleSlaBreached($review);
        }
    }

    /**
     * Envoie l'alerte SLA (20h écoulées, 4h restantes).
     */
    private function sendSlaWarning(LegalReviewQueue $review): void
    {
        $review->update(['alert_sent_at' => now()]);

        // Notifier le conseiller assigné
        if ($review->assignedReviewer) {
            $this->notificationService->sendSlaWarning(
                $review->property,
                $review->assignedReviewer,
                $review->remaining_minutes
            );
        }

        // Notifier les admins
        $this->notificationService->sendSlaWarningToAdmins($review->property, $review->remaining_minutes);
    }

    /**
     * Gère le dépassement de SLA : marque, notifie et réassigne si possible.
     */
    private function handleSlaBreached(LegalReviewQueue $review): void
    {
        $review->markSlaBreached();

        // Escalade vers l'admin
        $this->notificationService->sendSlaBreachEscalation($review->property);

        // Tentative de réassignation automatique
        $newReviewer = $this->findAvailableReviewer();
        if ($newReviewer && $newReviewer->id !== $review->assigned_to) {
            $admin = User::role('admin')->first();
            if ($admin) {
                $this->reassign($review, $newReviewer, $admin);
            }
        }

        event(new SlaBreached($review));
    }

    // =========================================================================
    // TABLEAU DE BORD — File d'attente
    // =========================================================================

    /**
     * Retourne la file d'attente avec statistiques pour le dashboard admin/legal.
     */
    public function getQueue(User $user, array $filters = []): array
    {
        $query = LegalReviewQueue::with([
            'property:id,title,city,listing_type,status',
            'assignedReviewer:id,first_name,last_name',
            'opinion:review_queue_id,verdict,issued_at',
        ])->orderBy('sla_deadline');

        // Les conseillers voient uniquement leurs dossiers + non assignés
        if ($user->hasRole('legal') && ! $user->hasRole('admin')) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                  ->orWhere('status', LegalReviewQueue::STATUS_QUEUED);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['sla_breached'])) {
            $query->where('sla_breached', $filters['sla_breached']);
        }

        $reviews = $query->paginate(20);

        // Statistiques globales
        $stats = [
            'total_queued'    => LegalReviewQueue::where('status', LegalReviewQueue::STATUS_QUEUED)->count(),
            'total_in_review' => LegalReviewQueue::where('status', LegalReviewQueue::STATUS_IN_REVIEW)->count(),
            'total_urgent'    => LegalReviewQueue::urgent()->count(),
            'total_breached'  => LegalReviewQueue::where('sla_breached', true)->active()->count(),
            'avg_review_hours'=> round(LegalReviewQueue::where('status', LegalReviewQueue::STATUS_COMPLETED)
                ->whereNotNull('duration_minutes')
                ->avg('duration_minutes') / 60, 1),
        ];

        return compact('reviews', 'stats');
    }

    /**
     * Métriques de performance d'un conseiller (mois courant + historique).
     */
    public function getReviewerMetrics(User $reviewer): array
    {
        $current = ReviewerPerformanceMetrics::where('reviewer_id', $reviewer->id)
            ->where('year', now()->year)
            ->where('month', now()->month)
            ->first();

        $history = ReviewerPerformanceMetrics::where('reviewer_id', $reviewer->id)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->limit(12)
            ->get();

        return [
            'reviewer'   => $reviewer->only(['id', 'first_name', 'last_name']),
            'current'    => $current,
            'history'    => $history,
            'active_reviews' => LegalReviewQueue::where('assigned_to', $reviewer->id)
                ->whereIn('status', [LegalReviewQueue::STATUS_ASSIGNED, LegalReviewQueue::STATUS_IN_REVIEW])
                ->count(),
        ];
    }

    // =========================================================================
    // MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Applique la transition d'état selon le verdict de l'avis juridique.
     */
    private function applyVerdict(Property $property, User $reviewer, LegalOpinion $opinion): void
    {
        match ($opinion->verdict) {
            LegalOpinion::VERDICT_APPROVED => $property->transitionTo('approved', $reviewer, $opinion->public_comment),
            LegalOpinion::VERDICT_REJECTED => $property->transitionTo('revision', $reviewer, $opinion->public_comment),
            LegalOpinion::VERDICT_REVISION => $property->transitionTo('revision', $reviewer, $opinion->public_comment),
        };

        // Publication automatique après approbation
        if ($opinion->verdict === LegalOpinion::VERDICT_APPROVED) {
            $property->transitionTo('published', $reviewer, 'Publication automatique post-validation');
        }
    }

    /**
     * Valide les données de l'avis juridique.
     *
     * @throws ValidationException
     */
    private function validateOpinionData(array $data): void
    {
        $errors = [];

        if (empty($data['verdict'])) {
            $errors['verdict'] = 'Le verdict est obligatoire.';
        }

        if (empty($data['summary']) || strlen($data['summary']) < 50) {
            $errors['summary'] = 'Le résumé doit contenir au moins 50 caractères.';
        }

        if ($data['verdict'] === LegalOpinion::VERDICT_REVISION && empty($data['required_corrections'])) {
            $errors['required_corrections'] = 'Les corrections requises doivent être listées.';
        }

        if ($data['verdict'] === LegalOpinion::VERDICT_REJECTED && empty($data['public_comment'])) {
            $errors['public_comment'] = 'Un commentaire public est obligatoire pour un rejet.';
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Met à jour les métriques mensuelles du conseiller après une révision.
     */
    private function updateReviewerMetrics(User $reviewer, LegalReviewQueue $review): void
    {
        $metrics = ReviewerPerformanceMetrics::firstOrCreate(
            ['reviewer_id' => $reviewer->id, 'year' => now()->year, 'month' => now()->month],
            ['total_reviews' => 0, 'approved_count' => 0, 'rejected_count' => 0, 'revision_count' => 0]
        );

        $opinion = $review->opinion;
        $metrics->increment('total_reviews');

        match ($opinion->verdict) {
            LegalOpinion::VERDICT_APPROVED => $metrics->increment('approved_count'),
            LegalOpinion::VERDICT_REJECTED => $metrics->increment('rejected_count'),
            LegalOpinion::VERDICT_REVISION => $metrics->increment('revision_count'),
        };

        if ($review->sla_breached) {
            $metrics->increment('sla_breached_count');
        }

        // Recalcul durée moyenne et taux de conformité SLA
        $allReviews = LegalReviewQueue::where('assigned_to', $reviewer->id)
            ->where('status', LegalReviewQueue::STATUS_COMPLETED)
            ->whereYear('completed_at', now()->year)
            ->whereMonth('completed_at', now()->month)
            ->get();

        $avgDuration = $allReviews->avg('duration_minutes');
        $slaCompliance = $allReviews->count() > 0
            ? $allReviews->where('sla_breached', false)->count() / $allReviews->count() * 100
            : 100;

        $metrics->update([
            'avg_duration_hours'  => round($avgDuration / 60, 2),
            'sla_compliance_rate' => round($slaCompliance, 2),
        ]);
    }
}
