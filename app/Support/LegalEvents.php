<?php

namespace App\Events\Legal;

use App\Models\LegalReview;
use App\Models\LegalReviewOpinion;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement : un bien vient d'être soumis à la file de validation.
 * Déclenche la création du dossier LegalReview et les notifications.
 */
class LegalReviewSubmitted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly LegalReview $review) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('legal.queue')]; // tableau de bord conseiller temps réel
    }
}


/**
 * Événement : une décision a été rendue sur un dossier.
 * Déclenche la mise à jour du bien et les notifications au propriétaire.
 */
class LegalReviewCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly LegalReview        $review,
        public readonly LegalReviewOpinion $opinion,
    ) {}

    public function broadcastOn(): array
    {
        // Canal privé du propriétaire pour notification temps réel
        return [
            new PrivateChannel('user.' . $this->review->property->owner_id),
            new PrivateChannel('legal.queue'),
        ];
    }

    /**
     * Données broadcastées vers le frontend.
     */
    public function broadcastWith(): array
    {
        return [
            'review_id'      => $this->review->id,
            'property_id'    => $this->review->property_id,
            'property_title' => $this->review->property->title,
            'verdict'        => $this->opinion->verdict,
            'decided_at'     => $this->review->decided_at->toIso8601String(),
        ];
    }
}


/**
 * Événement : SLA dépassé, dossier escaladé à l'admin.
 * Déclenche les alertes d'urgence.
 */
class LegalReviewEscalated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly LegalReview $review) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.alerts')];
    }

    public function broadcastWith(): array
    {
        return [
            'review_id'      => $this->review->id,
            'property_title' => $this->review->property->title,
            'assigned_to'    => $this->review->assignedTo?->full_name,
            'sla_deadline'   => $this->review->sla_deadline->toIso8601String(),
        ];
    }
}
