<?php

namespace App\Services\Saas;

use App\Models\CommissionConfig;
use App\Models\Property;
use App\Models\PropertyBoost;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Notifications\Saas\SubscriptionActivatedNotification;
use App\Notifications\Saas\SubscriptionExpiringSoonNotification;
use App\Notifications\Saas\SubscriptionRenewedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service de gestion des abonnements SaaS.
 * Souscription, renouvellement, annulation et facturation.
 */
class SubscriptionService
{
    // =========================================================================
    // SOUSCRIPTION
    // =========================================================================

    /**
     * Souscrit à un plan d'abonnement.
     * Crée la souscription avec période d'essai si applicable.
     *
     * @throws ValidationException
     */
    public function subscribe(
        User             $user,
        SubscriptionPlan $plan,
        string           $billingCycle = 'monthly',
        string           $paymentMethod = 'mtn_momo',
        ?string          $paymentPhone = null
    ): UserSubscription {
        // Annuler l'abonnement actif précédent si upgrade/downgrade
        $existing = UserSubscription::active()
            ->where('user_id', $user->id)
            ->first();

        return DB::transaction(function () use ($user, $plan, $billingCycle, $paymentMethod, $paymentPhone, $existing) {
            if ($existing) {
                $existing->update([
                    'status'              => UserSubscription::STATUS_CANCELLED,
                    'cancelled_at'        => now(),
                    'cancellation_reason' => 'Upgrade vers ' . $plan->name,
                ]);
            }

            // Période d'essai ou activation directe
            $hasTrial  = $plan->trial_days > 0 && ! $user->hasHadTrial();
            $duration  = $billingCycle === 'yearly' ? 365 : 30;
            $amount    = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;

            $subscription = UserSubscription::create([
                'user_id'               => $user->id,
                'plan_id'               => $plan->id,
                'status'                => $hasTrial ? UserSubscription::STATUS_TRIAL : UserSubscription::STATUS_ACTIVE,
                'billing_cycle'         => $billingCycle,
                'amount_paid'           => $hasTrial ? 0 : $amount,
                'currency'              => $plan->currency,
                'trial_ends_at'         => $hasTrial ? now()->addDays($plan->trial_days) : null,
                'current_period_start'  => now(),
                'current_period_end'    => $hasTrial
                    ? now()->addDays($plan->trial_days)
                    : now()->addDays($duration),
                'auto_renew'            => true,
                'payment_method'        => $paymentMethod,
                'payment_phone'         => $paymentPhone,
                'boost_credits_remaining' => $plan->boost_credits_monthly,
                'previous_subscription_id' => $existing?->id,
            ]);

            // Générer une facture si paiement immédiat
            if (! $hasTrial && $amount > 0) {
                $this->generateInvoice($subscription, $amount);
            }

            $user->notify(new SubscriptionActivatedNotification($subscription));

            return $subscription;
        });
    }

    // =========================================================================
    // RENOUVELLEMENT AUTOMATIQUE
    // =========================================================================

    /**
     * Renouvelle les abonnements arrivant à expiration.
     * Appelé par le Scheduler toutes les heures.
     *
     * @return array{renewed: int, failed: int, notified_expiring: int}
     */
    public function processRenewals(): array
    {
        $stats = ['renewed' => 0, 'failed' => 0, 'notified_expiring' => 0];

        // Renouvellement automatique
        UserSubscription::dueForRenewal()->with(['user', 'plan'])->each(function (UserSubscription $sub) use (&$stats) {
            try {
                DB::transaction(function () use ($sub) {
                    $amount = $sub->billing_cycle === 'yearly'
                        ? $sub->plan->price_yearly
                        : $sub->plan->price_monthly;

                    if ($amount > 0) {
                        // Initier le paiement Mobile Money (via PaymentService)
                        // Simplifié ici — en production passer par PaymentService
                    }

                    $sub->renew();
                    $this->generateInvoice($sub, $amount);
                    $sub->user->notify(new SubscriptionRenewedNotification($sub));
                });
                $stats['renewed']++;
            } catch (\Throwable $e) {
                $sub->update(['status' => UserSubscription::STATUS_PAST_DUE]);
                \Illuminate\Support\Facades\Log::error("Renouvellement échoué pour subscription {$sub->id}: " . $e->getMessage());
                $stats['failed']++;
            }
        });

        // Alertes d'expiration imminente (J-7 et J-3)
        UserSubscription::expiringSoon(7)->with('user')->each(function (UserSubscription $sub) use (&$stats) {
            $sub->user->notify(new SubscriptionExpiringSoonNotification($sub));
            $stats['notified_expiring']++;
        });

        // Expiration des abonnements past_due > 3 jours
        UserSubscription::where('status', UserSubscription::STATUS_PAST_DUE)
            ->where('current_period_end', '<', now()->subDays(3))
            ->update(['status' => UserSubscription::STATUS_EXPIRED]);

        return $stats;
    }

    // =========================================================================
    // ANNULATION
    // =========================================================================

    /**
     * Annule un abonnement à la fin de la période courante.
     */
    public function cancel(UserSubscription $subscription, string $reason = ''): void
    {
        $subscription->update([
            'auto_renew'              => false,
            'cancel_at_period_end'    => $subscription->current_period_end,
            'cancellation_reason'     => $reason,
            'status'                  => UserSubscription::STATUS_CANCELLED,
            'cancelled_at'            => now(),
        ]);
        // L'abonnement reste actif jusqu'à current_period_end
    }

    // =========================================================================
    // FACTURES
    // =========================================================================

    /**
     * Génère une facture pour un abonnement.
     */
    public function generateInvoice(UserSubscription $subscription, float $amount): SubscriptionInvoice
    {
        $invoiceNumber = 'INV-' . now()->format('Y') . '-' . str_pad(
            SubscriptionInvoice::count() + 1, 6, '0', STR_PAD_LEFT
        );

        return SubscriptionInvoice::create([
            'subscription_id' => $subscription->id,
            'user_id'         => $subscription->user_id,
            'invoice_number'  => $invoiceNumber,
            'amount'          => $amount,
            'currency'        => $subscription->currency,
            'status'          => 'sent',
            'issued_at'       => now(),
            'due_at'          => now()->addDays(7),
            'line_items'      => [[
                'description' => $subscription->plan->name . ' (' . ucfirst($subscription->billing_cycle) . ')',
                'amount'      => $amount,
                'currency'    => $subscription->currency,
            ]],
        ]);
    }
}


/**
 * Service de gestion des boosts de visibilité.
 * Achat, activation et expiration des boosts d'annonces.
 */
class BoostService
{
    // Tarifs des boosts (en XAF)
    private const BOOST_PRICES = [
        'featured'    => ['7d' => 5_000,  '14d' => 9_000,  '30d' => 18_000],
        'highlighted' => ['7d' => 3_000,  '14d' => 5_500,  '30d' => 10_000],
        'urgent'      => ['7d' => 2_000,  '14d' => 3_500,  '30d' => 7_000],
        'refresh'     => ['1d' => 500,    '3d'  => 1_200,  '7d'  => 2_500],
    ];

    private const BOOST_SCORES = [
        'featured'    => 100,
        'highlighted' => 60,
        'urgent'      => 40,
        'refresh'     => 20,
    ];

    /**
     * Applique un boost à un bien (via crédits de plan ou paiement).
     *
     * @throws ValidationException
     */
    public function boost(
        Property $property,
        User     $owner,
        string   $type,
        int      $durationDays,
        bool     $useCredits = false
    ): PropertyBoost {
        $this->assertPropertyIsBoostable($property, $owner);

        $subscription = UserSubscription::active()->where('user_id', $owner->id)->first();

        if ($useCredits) {
            if (! $subscription?->hasBoostCredits()) {
                throw ValidationException::withMessages([
                    'credits' => 'Aucun crédit boost disponible sur votre abonnement.',
                ]);
            }
            $subscription->useBoostCredit();
            $pricePaid = 0;
        } else {
            $durationKey = "{$durationDays}d";
            $pricePaid   = self::BOOST_PRICES[$type][$durationKey] ?? null;

            if ($pricePaid === null) {
                throw ValidationException::withMessages([
                    'duration' => "Durée non disponible pour le boost '{$type}'.",
                ]);
            }
        }

        return DB::transaction(function () use ($property, $owner, $type, $durationDays, $pricePaid, $useCredits, $subscription) {
            // Désactiver les boosts du même type déjà actifs
            PropertyBoost::where('property_id', $property->id)
                ->where('type', $type)
                ->currentlyActive()
                ->update(['is_active' => false]);

            $boost = PropertyBoost::create([
                'property_id'          => $property->id,
                'owner_id'             => $owner->id,
                'subscription_id'      => $subscription?->id,
                'type'                 => $type,
                'boost_score_added'    => self::BOOST_SCORES[$type],
                'duration_days'        => $durationDays,
                'price_paid'           => $pricePaid,
                'currency'             => 'XAF',
                'is_paid_with_credits' => $useCredits,
                'starts_at'            => now(),
                'ends_at'              => now()->addDays($durationDays),
                'is_active'            => true,
            ]);

            // Mettre à jour le score du bien
            $this->recalculateBoostScore($property);

            return $boost;
        });
    }

    /**
     * Recalcule le boost_score d'un bien selon les boosts actifs.
     */
    public function recalculateBoostScore(Property $property): void
    {
        $activeBoosts = PropertyBoost::where('property_id', $property->id)
            ->currentlyActive()
            ->sum('boost_score_added');

        // Decay : le score de base diminue de 1 par jour depuis la publication
        $ageDecay = $property->published_at
            ? min(50, (int) now()->diffInDays($property->published_at))
            : 0;

        $finalScore = max(0, $activeBoosts - $ageDecay);

        $property->update(['boost_score' => $finalScore, 'is_boosted' => $activeBoosts > 0]);
    }

    /**
     * Expire les boosts terminés et recalcule les scores.
     * Appelé par le Scheduler quotidiennement.
     */
    public function expireBoosts(): int
    {
        $expired = PropertyBoost::currentlyActive()
            ->where('ends_at', '<', now())
            ->get();

        foreach ($expired as $boost) {
            $boost->update(['is_active' => false]);
            $this->recalculateBoostScore($boost->property);
        }

        return $expired->count();
    }

    private function assertPropertyIsBoostable(Property $property, User $owner): void
    {
        if ($property->owner_id !== $owner->id) {
            throw ValidationException::withMessages(['property' => 'Ce bien ne vous appartient pas.']);
        }

        if (! in_array($property->status, ['published', 'reserved'])) {
            throw ValidationException::withMessages(['property' => "Seuls les biens publiés peuvent être boostés."]);
        }
    }
}


/**
 * Moteur de calcul des commissions.
 * Applique la règle la plus prioritaire selon listing_type, ville, plan.
 */
class CommissionEngine
{
    /**
     * Calcule la commission applicable pour une transaction.
     *
     * @return array{rate: float, amount: float, min_amount: float, config_id: int}
     */
    public function calculate(
        Property          $property,
        float             $transactionAmount,
        ?UserSubscription $subscription = null
    ): array {
        // Récupérer les règles applicables par priorité décroissante
        $configs = CommissionConfig::where('is_active', true)
            ->where(fn($q) => $q
                ->where('listing_type', $property->listing_type)
                ->orWhere('listing_type', 'both')
            )
            ->where(fn($q) => $q
                ->whereNull('city')
                ->orWhere('city', $property->city)
            )
            ->where(fn($q) => $q
                ->whereNull('country_code')
                ->orWhere('country_code', $property->country_code)
            )
            ->where(fn($q) => $q
                ->whereNull('plan_id')
                ->orWhere('plan_id', $subscription?->plan_id)
            )
            ->orderByDesc('priority')
            ->get();

        // Prendre la règle la plus prioritaire
        $config = $configs->first();

        if (! $config) {
            // Fallback absolu : 3% vente, 5% location
            $rate = $property->listing_type === 'sale' ? 0.03 : 0.05;
            return ['rate' => $rate, 'amount' => round($transactionAmount * $rate, 2), 'min_amount' => 0, 'config_id' => null];
        }

        $commissionAmount = round($transactionAmount * $config->rate, 2);

        // Appliquer le minimum
        $commissionAmount = max($commissionAmount, $config->min_amount);

        // Appliquer le plafond
        if ($config->max_amount) {
            $commissionAmount = min($commissionAmount, $config->max_amount);
        }

        return [
            'rate'       => $config->rate,
            'amount'     => $commissionAmount,
            'min_amount' => $config->min_amount,
            'config_id'  => $config->id,
        ];
    }
}


/**
 * Guard de limites du plan (Middleware/Policy).
 * Vérifie les quotas avant les actions critiques.
 */
class PlanLimitGuard
{
    /**
     * Vérifie si l'utilisateur peut créer un nouveau bien.
     *
     * @throws ValidationException
     */
    public function assertCanCreateProperty(User $user): void
    {
        $subscription = UserSubscription::active()->where('user_id', $user->id)->with('plan')->first();

        // Sans abonnement → plan gratuit implicite (3 annonces max)
        if (! $subscription) {
            $propertiesCount = Property::where('owner_id', $user->id)
                ->whereNotIn('status', ['archived', 'sold', 'rented'])
                ->count();

            if ($propertiesCount >= 3) {
                throw ValidationException::withMessages([
                    'subscription' => "Vous avez atteint la limite de 3 annonces du plan gratuit. Passez au plan Premium pour en publier davantage.",
                ]);
            }
            return;
        }

        if (! $subscription->canPublishProperty()) {
            $max = $subscription->plan->max_properties;
            throw ValidationException::withMessages([
                'subscription' => "Vous avez atteint la limite de {$max} annonces de votre plan {$subscription->plan->name}.",
            ]);
        }
    }

    /**
     * Vérifie si l'utilisateur peut uploader une photo supplémentaire.
     *
     * @throws ValidationException
     */
    public function assertCanUploadPhoto(User $user, Property $property): void
    {
        $subscription = UserSubscription::active()->where('user_id', $user->id)->with('plan')->first();
        $maxPhotos    = $subscription?->plan->max_photos_per_property ?? 5;

        if ($maxPhotos !== -1) {
            $currentPhotos = $property->media()->where('type', 'photo')->count();
            if ($currentPhotos >= $maxPhotos) {
                throw ValidationException::withMessages([
                    'subscription' => "Votre plan autorise {$maxPhotos} photos maximum par annonce.",
                ]);
            }
        }
    }
}
