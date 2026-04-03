<?php

namespace App\Notifications\Legal;

use App\Models\LegalReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification : nouveau dossier soumis à la file.
 * Envoyée aux conseillers juridiques et à l'admin.
 */
class LegalNewReviewNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly LegalReview $review) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $property = $this->review->property;

        return (new MailMessage)
            ->subject("📋 Nouveau dossier à réviser — {$property->title}")
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line("Un nouveau bien immobilier vient d'être soumis à la validation juridique.")
            ->line("**Bien :** {$property->title}")
            ->line("**Ville :** {$property->city}")
            ->line("**Prix :** {$property->formatted_price}")
            ->line("**SLA deadline :** " . $this->review->sla_deadline->format('d/m/Y à H:i'))
            ->line("**Round :** #{$this->review->review_round}")
            ->action('Accéder au dossier', url("/dashboard/juridique/revision/{$property->id}"))
            ->line('Merci de traiter ce dossier dans les 24 heures.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'           => 'new_review',
            'review_id'      => $this->review->id,
            'property_id'    => $this->review->property_id,
            'property_title' => $this->review->property->title,
            'sla_deadline'   => $this->review->sla_deadline->toIso8601String(),
        ];
    }
}


/**
 * Notification : assignation d'un dossier à un conseiller.
 */
class LegalAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly LegalReview $review) {}

    public function via(object $notifiable): array { return ['mail', 'database']; }

    public function toMail(object $notifiable): MailMessage
    {
        $property = $this->review->property;

        return (new MailMessage)
            ->subject("📂 Dossier assigné — {$property->title}")
            ->greeting("Bonjour {$notifiable->first_name},")
            ->line("Le dossier suivant vous a été assigné.")
            ->line("**Bien :** {$property->title} ({$property->city})")
            ->line("**Deadline SLA :** " . $this->review->sla_deadline->format('d/m/Y à H:i'))
            ->line("**Priorité :** " . ucfirst($this->review->priority))
            ->action('Commencer la révision', url("/dashboard/juridique/revision/{$property->id}"))
            ->line('Vous avez ' . $this->review->sla_remaining_hours . 'h pour rendre votre avis.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'review_assigned',
            'review_id'   => $this->review->id,
            'property_id' => $this->review->property_id,
        ];
    }
}


/**
 * Notification : alerte SLA — 4h avant la deadline (T+20h).
 */
class SlaWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly LegalReview $review,
        private readonly float       $remainingHours
    ) {}

    public function via(object $notifiable): array { return ['mail', 'database']; }

    public function toMail(object $notifiable): MailMessage
    {
        $hours = round($this->remainingHours, 1);

        return (new MailMessage)
            ->subject("⚠️ SLA à risque — {$hours}h restantes")
            ->greeting("Attention {$notifiable->first_name},")
            ->line("Le SLA du dossier ci-dessous expire dans **{$hours} heure(s)**.")
            ->line("**Bien :** {$this->review->property->title}")
            ->line("**Deadline :** " . $this->review->sla_deadline->format('d/m/Y à H:i'))
            ->action('Traiter maintenant', url("/dashboard/juridique/revision/{$this->review->property_id}"))
            ->error()
            ->line('Un dépassement entraîne une escalade automatique vers l\'administration.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'             => 'sla_warning',
            'review_id'        => $this->review->id,
            'remaining_hours'  => $this->remainingHours,
        ];
    }
}


/**
 * Notification : SLA dépassé — escalade admin.
 */
class SlaBreachedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly LegalReview $review) {}

    public function via(object $notifiable): array
    {
        // SMS pour le canal urgent
        return ['mail', 'vonage', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("🚨 SLA DÉPASSÉ — Action requise")
            ->greeting("Alerte {$notifiable->first_name},")
            ->line("**Un SLA de validation a été dépassé.** Une intervention immédiate est requise.")
            ->line("**Bien :** {$this->review->property->title}")
            ->line("**Assigné à :** " . ($this->review->assignedTo?->full_name ?? 'Non assigné'))
            ->line("**Deadline était :** " . $this->review->sla_deadline->format('d/m/Y à H:i'))
            ->action('Gérer l\'escalade', url("/dashboard/admin/legal/escalades"))
            ->error();
    }

    public function toVonage(object $notifiable): \Illuminate\Notifications\Messages\VonageMessage
    {
        return (new \Illuminate\Notifications\Messages\VonageMessage)
            ->content("⚠️ SLA DÉPASSÉ : {$this->review->property->title}. Connexion requise immédiatement.");
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'sla_breached', 'review_id' => $this->review->id];
    }
}


/**
 * Notification : décision finale envoyée au propriétaire.
 */
class LegalDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly LegalReview       $review,
        private readonly LegalReviewOpinion $opinion,
    ) {}

    public function via(object $notifiable): array { return ['mail', 'database']; }

    public function toMail(object $notifiable): MailMessage
    {
        $property = $this->review->property;
        $verdict  = $this->opinion->verdict;

        $subject = match ($verdict) {
            'approved'          => "✅ Votre bien a été approuvé — {$property->title}",
            'revision_required' => "📝 Corrections requises — {$property->title}",
            'rejected'          => "❌ Dossier rejeté — {$property->title}",
        };

        $mail = (new MailMessage)->subject($subject)->greeting("Bonjour {$notifiable->first_name},");

        match ($verdict) {
            'approved' => $mail
                ->line("Bonne nouvelle ! Votre bien **{$property->title}** a été validé par notre équipe juridique.")
                ->line("Il est désormais **publié et visible** sur la plateforme.")
                ->action('Voir mon annonce', url("/biens/{$property->slug}")),

            'revision_required' => $mail
                ->line("Votre dossier a été examiné. Des corrections sont nécessaires avant publication.")
                ->line("**Résumé :** " . $this->opinion->summary)
                ->line($this->opinion->public_comment ?? '')
                ->action('Corriger mon dossier', url("/dashboard/proprietaire/biens/{$property->id}/documents")),

            'rejected' => $mail
                ->error()
                ->line("Après examen approfondi, votre dossier **{$property->title}** ne peut pas être publié.")
                ->line("**Motif :** " . ($this->opinion->rejection_grounds ?? '—'))
                ->line($this->opinion->eligible_for_appeal
                    ? "Vous pouvez déposer un recours auprès de notre équipe."
                    : "Cette décision est définitive.")
                ->action('Contacter le support', url('/support')),
        };

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => "review_{$this->opinion->verdict}",
            'review_id'  => $this->review->id,
            'verdict'    => $this->opinion->verdict,
            'summary'    => $this->opinion->summary,
        ];
    }
}
