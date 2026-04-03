<?php

namespace App\Services\Legal;

use App\Models\LegalOpinion;
use App\Models\Property;
use App\Models\User;
use App\Notifications\Legal\OpinionApprovedNotification;
use App\Notifications\Legal\OpinionRejectedNotification;
use App\Notifications\Legal\RevisionRequestedNotification;
use App\Notifications\Legal\ReviewAssignedNotification;
use App\Notifications\Legal\SlaBreachEscalationNotification;
use App\Notifications\Legal\SlaWarningNotification;
use App\Notifications\Legal\SubmissionConfirmationNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Service de notifications du workflow juridique.
 * Centralise l'envoi de toutes les notifications liées au cycle de validation.
 * Utilise les canaux : email, SMS, in-app (database) et push.
 */
class NotificationService
{
    // =========================================================================
    // NOTIFICATIONS PROPRIÉTAIRE
    // =========================================================================

    /**
     * Confirmation de soumission au propriétaire.
     * Canal : email + in-app.
     */
    public function sendSubmissionConfirmation(Property $property, User $owner): void
    {
        $owner->notify(new SubmissionConfirmationNotification($property));
    }

    /**
     * Notification du résultat de l'avis juridique au propriétaire.
     * Canal : email + SMS + in-app (selon urgence et verdict).
     */
    public function sendOpinionNotification(Property $property, LegalOpinion $opinion): void
    {
        $owner = $property->owner;

        $notification = match ($opinion->verdict) {
            LegalOpinion::VERDICT_APPROVED => new OpinionApprovedNotification($property, $opinion),
            LegalOpinion::VERDICT_REJECTED => new OpinionRejectedNotification($property, $opinion),
            LegalOpinion::VERDICT_REVISION => new RevisionRequestedNotification($property, $opinion),
        };

        $owner->notify($notification);
    }

    // =========================================================================
    // NOTIFICATIONS CONSEILLER JURIDIQUE
    // =========================================================================

    /**
     * Notification d'assignation d'un nouveau dossier au conseiller.
     * Canal : email + in-app.
     */
    public function sendReviewAssignment(Property $property, User $reviewer): void
    {
        $reviewer->notify(new ReviewAssignedNotification($property));
    }

    /**
     * Alerte SLA : le conseiller a 4h pour rendre son avis.
     * Canal : email + SMS.
     */
    public function sendSlaWarning(Property $property, User $reviewer, int $remainingMinutes): void
    {
        $reviewer->notify(new SlaWarningNotification($property, $remainingMinutes));
    }

    /**
     * Notification de réassignation (nouveau ou ancien conseiller).
     */
    public function sendReassignmentNotice(Property $property, User $reviewer, string $type): void
    {
        $reviewer->notify(new ReviewAssignedNotification($property, reassigned: ($type === 'assigned')));
    }

    // =========================================================================
    // NOTIFICATIONS ADMIN
    // =========================================================================

    /**
     * Alerte SLA pour les administrateurs (4h restantes).
     */
    public function sendSlaWarningToAdmins(Property $property, int $remainingMinutes): void
    {
        $admins = User::role('admin')->where('is_active', true)->get();
        Notification::send($admins, new SlaWarningNotification($property, $remainingMinutes, forAdmin: true));
    }

    /**
     * Escalade SLA dépassé — tous les admins sont alertés.
     * Canal : email + SMS (critique).
     */
    public function sendSlaBreachEscalation(Property $property): void
    {
        $admins = User::role('admin')->where('is_active', true)->get();
        Notification::send($admins, new SlaBreachEscalationNotification($property));
    }
}


// ─────────────────────────────────────────────────────────────────────────────
// NOTIFICATIONS (stubs — à implémenter avec les canaux réels)
// Chaque notification définit via() selon la criticité.
// ─────────────────────────────────────────────────────────────────────────────

namespace App\Notifications\Legal;

use App\Models\LegalOpinion;
use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification : Dossier approuvé et publié.
 * Canaux : email + in-app (database).
 */
class OpinionApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Property     $property,
        private readonly LegalOpinion $opinion
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("✅ Votre bien a été validé — {$this->property->title}")
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line("Votre bien **{$this->property->title}** a été validé par notre équipe juridique.")
            ->line("Il est maintenant **publié** et visible des acheteurs potentiels.")
            ->when($this->opinion->public_comment, fn($mail) =>
                $mail->line("**Commentaire du conseiller :** {$this->opinion->public_comment}")
            )
            ->action('Voir mon bien', url("/biens/{$this->property->slug}"))
            ->line('Merci de votre confiance.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'opinion_approved',
            'property_id' => $this->property->id,
            'title'       => "Bien approuvé : {$this->property->title}",
            'message'     => "Votre bien est maintenant publié.",
            'url'         => "/biens/{$this->property->slug}",
        ];
    }
}

/**
 * Notification : Corrections demandées par le conseiller.
 * Canaux : email + SMS + in-app.
 */
class RevisionRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Property     $property,
        private readonly LegalOpinion $opinion
    ) {}

    public function via(object $notifiable): array
    {
        // SMS pour les corrections (action requise urgente)
        return ['mail', 'database', 'vonage'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $corrections = collect($this->opinion->required_corrections ?? [])
            ->map(fn($c) => "- {$c['description']}")
            ->join("\n");

        return (new MailMessage)
            ->subject("⚠️ Corrections requises — {$this->property->title}")
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line("Des corrections sont nécessaires pour valider votre bien **{$this->property->title}**.")
            ->line("**Résumé :** {$this->opinion->public_comment}")
            ->line("**Corrections requises :**\n{$corrections}")
            ->action('Corriger mon dossier', url("/dashboard/proprietaire/biens/{$this->property->id}/editer"))
            ->line("Vous avez jusqu'à la re-soumission pour apporter les corrections demandées.");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'             => 'revision_required',
            'property_id'      => $this->property->id,
            'title'            => "Corrections requises : {$this->property->title}",
            'message'          => $this->opinion->public_comment,
            'corrections_count'=> $this->opinion->corrections_count,
            'url'              => "/dashboard/proprietaire/biens/{$this->property->id}/editer",
        ];
    }
}

/**
 * Notification : Alerte SLA pour conseiller et admin.
 */
class SlaWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Property $property,
        private readonly int      $remainingMinutes,
        private readonly bool     $forAdmin = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'vonage']; // SMS car urgent
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hours   = floor($this->remainingMinutes / 60);
        $minutes = $this->remainingMinutes % 60;

        if ($this->forAdmin) {
            return (new MailMessage)
                ->subject("🚨 SLA Alerte — {$this->property->title}")
                ->line("Le dossier **{$this->property->title}** approche de son délai SLA.")
                ->line("Temps restant : **{$hours}h {$minutes}min**")
                ->action('Voir la file de validation', url('/dashboard/admin/validation'));
        }

        return (new MailMessage)
            ->subject("⏰ Avis requis dans {$hours}h {$minutes}min — {$this->property->title}")
            ->line("Vous avez **{$hours}h {$minutes}min** pour rendre votre avis sur le dossier **{$this->property->title}**.")
            ->action('Accéder au dossier', url("/dashboard/juridique/revision/{$this->property->id}"));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'               => 'sla_warning',
            'property_id'        => $this->property->id,
            'remaining_minutes'  => $this->remainingMinutes,
            'title'              => 'Alerte SLA',
            'message'            => "Il reste {$this->remainingMinutes} min pour valider {$this->property->title}.",
        ];
    }
}

/**
 * Notification : SLA dépassé — escalade admin.
 */
class SlaBreachEscalationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Property $property) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'vonage']; // SMS critique
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("🔴 SLA DÉPASSÉ — {$this->property->title}")
            ->error()
            ->line("Le SLA de 24h a été dépassé pour le dossier **{$this->property->title}**.")
            ->line("Action requise : réassigner ou traiter immédiatement.")
            ->action('Gérer la file de validation', url('/dashboard/admin/validation'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'sla_breach',
            'property_id' => $this->property->id,
            'title'       => '🔴 SLA dépassé',
            'message'     => "Le dossier {$this->property->title} a dépassé son SLA de 24h.",
            'urgent'      => true,
        ];
    }
}

// Stubs pour les autres notifications (même pattern)
class SubmissionConfirmationNotification extends Notification implements ShouldQueue { use Queueable; public function __construct(private Property $property) {} public function via($n): array { return ['mail', 'database']; } public function toMail($n): MailMessage { return (new MailMessage)->subject("Dossier soumis — {$this->property->title}")->line("Votre dossier a bien été reçu. Réponse sous 24h.")->action('Suivre mon dossier', url("/dashboard/proprietaire")); } public function toArray($n): array { return ['type' => 'submission_confirmed', 'property_id' => $this->property->id, 'title' => 'Dossier soumis', 'message' => 'Votre dossier est en cours de validation.']; } }
class OpinionRejectedNotification extends Notification implements ShouldQueue { use Queueable; public function __construct(private Property $p, private LegalOpinion $o) {} public function via($n): array { return ['mail', 'database', 'vonage']; } public function toMail($n): MailMessage { return (new MailMessage)->subject("❌ Dossier rejeté — {$this->p->title}")->line("Votre dossier a été rejeté.")->line($this->o->public_comment)->action('Voir les détails', url("/dashboard/proprietaire")); } public function toArray($n): array { return ['type' => 'opinion_rejected', 'property_id' => $this->p->id, 'title' => 'Dossier rejeté', 'message' => $this->o->public_comment]; } }
class ReviewAssignedNotification extends Notification implements ShouldQueue { use Queueable; public function __construct(private Property $p, private bool $reassigned = false) {} public function via($n): array { return ['mail', 'database']; } public function toMail($n): MailMessage { return (new MailMessage)->subject("Nouveau dossier à réviser — {$this->p->title}")->line($this->reassigned ? 'Un dossier vous a été réassigné.' : 'Un nouveau dossier vous a été assigné.')->action('Accéder au dossier', url("/dashboard/juridique/revision/{$this->p->id}")); } public function toArray($n): array { return ['type' => 'review_assigned', 'property_id' => $this->p->id, 'title' => 'Dossier assigné', 'message' => "Le dossier {$this->p->title} vous est assigné."]; } }
