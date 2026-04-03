<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceLead;
use App\Models\MarketplacePartner;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Services\Saas\BoostService;
use App\Services\Saas\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Contrôleur REST — Monétisation SaaS (Module 10).
 * Plans, abonnements, boosts, marketplace partenaires.
 */
class SaasController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly BoostService        $boostService,
    ) {}

    // =========================================================================
    // GET /api/v1/plans
    // =========================================================================

    /**
     * Retourne les plans disponibles avec les fonctionnalités et tarifs.
     *
     * @response 200 { data: SubscriptionPlan[] }
     */
    public function plans(): JsonResponse
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn($plan) => [
                'id'                       => $plan->id,
                'code'                     => $plan->code,
                'name'                     => $plan->name,
                'description'              => $plan->description,
                'price_monthly'            => $plan->price_monthly,
                'price_yearly'             => $plan->price_yearly,
                'yearly_discount_pct'      => $plan->yearly_discount_pct,
                'currency'                 => $plan->currency,
                'max_properties'           => $plan->max_properties === -1 ? 'Illimité' : $plan->max_properties,
                'max_photos_per_property'  => $plan->max_photos_per_property === -1 ? 'Illimité' : $plan->max_photos_per_property,
                'boost_credits_monthly'    => $plan->boost_credits_monthly,
                'has_analytics'            => $plan->has_analytics,
                'has_priority_review'      => $plan->has_priority_review,
                'has_api_access'           => $plan->has_api_access,
                'trial_days'               => $plan->trial_days,
                'features'                 => $plan->features,
                'is_free'                  => $plan->price_monthly == 0,
            ]);

        // Si authentifié, indiquer le plan actuel
        $currentPlanId = null;
        if ($user = auth()->user()) {
            $currentPlanId = UserSubscription::active()
                ->where('user_id', $user->id)
                ->value('plan_id');
        }

        return response()->json([
            'success'        => true,
            'data'           => $plans,
            'current_plan_id'=> $currentPlanId,
        ]);
    }

    // =========================================================================
    // POST /api/v1/subscriptions
    // =========================================================================

    /**
     * Souscrit à un plan d'abonnement.
     *
     * @response 201 { data: UserSubscription }
     */
    public function subscribe(Request $request): JsonResponse
    {
        $request->validate([
            'plan_code'      => 'required|string|exists:subscription_plans,code',
            'billing_cycle'  => 'required|in:monthly,yearly',
            'payment_method' => 'required|in:mtn_momo,orange_money,bank_transfer',
            'payment_phone'  => 'required_if:payment_method,mtn_momo,orange_money|nullable|string|regex:/^\+[1-9]\d{7,14}$/',
        ]);

        $plan         = SubscriptionPlan::where('code', $request->input('plan_code'))->firstOrFail();
        $subscription = $this->subscriptionService->subscribe(
            $request->user(),
            $plan,
            $request->input('billing_cycle'),
            $request->input('payment_method'),
            $request->input('payment_phone')
        );

        return response()->json([
            'success' => true,
            'message' => $subscription->status === 'trial'
                ? "Essai gratuit de {$plan->trial_days} jours activé !"
                : "Abonnement {$plan->name} activé.",
            'data'    => [
                'id'                  => $subscription->id,
                'plan'                => $plan->name,
                'status'              => $subscription->status,
                'billing_cycle'       => $subscription->billing_cycle,
                'current_period_end'  => $subscription->current_period_end->toIso8601String(),
                'trial_ends_at'       => $subscription->trial_ends_at?->toIso8601String(),
                'boost_credits'       => $subscription->boost_credits_remaining,
            ],
        ], 201);
    }

    // =========================================================================
    // GET /api/v1/subscriptions/current
    // =========================================================================

    /**
     * Retourne l'abonnement actif de l'utilisateur connecté.
     *
     * @response 200 { data: UserSubscription | null }
     */
    public function currentSubscription(): JsonResponse
    {
        $subscription = UserSubscription::active()
            ->where('user_id', auth()->id())
            ->with('plan')
            ->first();

        if (! $subscription) {
            return response()->json([
                'success' => true,
                'data'    => null,
                'message' => 'Aucun abonnement actif. Vous utilisez le plan gratuit.',
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                      => $subscription->id,
                'plan'                    => $subscription->plan,
                'status'                  => $subscription->status,
                'billing_cycle'           => $subscription->billing_cycle,
                'days_remaining'          => $subscription->days_remaining,
                'current_period_end'      => $subscription->current_period_end->toIso8601String(),
                'auto_renew'              => $subscription->auto_renew,
                'properties_used'         => $subscription->properties_used,
                'boost_credits_remaining' => $subscription->boost_credits_remaining,
                'can_publish_property'    => $subscription->canPublishProperty(),
            ],
        ]);
    }

    // =========================================================================
    // DELETE /api/v1/subscriptions/current
    // =========================================================================

    /**
     * Annule l'abonnement actif à la fin de la période.
     *
     * @response 200 { message }
     */
    public function cancelSubscription(Request $request): JsonResponse
    {
        $request->validate(['reason' => 'sometimes|string|max:500']);

        $subscription = UserSubscription::active()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->subscriptionService->cancel($subscription, $request->input('reason', ''));

        return response()->json([
            'success' => true,
            'message' => "Abonnement annulé. Vous conservez l'accès jusqu'au " .
                $subscription->current_period_end->format('d/m/Y') . '.',
        ]);
    }

    // =========================================================================
    // POST /api/v1/properties/{property}/boost
    // =========================================================================

    /**
     * Applique un boost de visibilité à un bien.
     *
     * @response 201 { data: PropertyBoost }
     */
    public function boostProperty(Request $request, \App\Models\Property $property): JsonResponse
    {
        $request->validate([
            'type'          => 'required|in:featured,highlighted,urgent,refresh',
            'duration_days' => 'required|integer|in:1,3,7,14,30',
            'use_credits'   => 'sometimes|boolean',
        ]);

        $boost = $this->boostService->boost(
            $property,
            $request->user(),
            $request->input('type'),
            $request->integer('duration_days'),
            $request->boolean('use_credits', false)
        );

        return response()->json([
            'success' => true,
            'message' => "Boost '{$boost->type}' activé pour {$boost->duration_days} jours.",
            'data'    => [
                'id'                => $boost->id,
                'type'              => $boost->type,
                'duration_days'     => $boost->duration_days,
                'ends_at'           => $boost->ends_at->toIso8601String(),
                'price_paid'        => $boost->price_paid,
                'used_credits'      => $boost->is_paid_with_credits,
                'new_boost_score'   => $property->fresh()->boost_score,
            ],
        ], 201);
    }

    // =========================================================================
    // Marketplace partenaires
    // =========================================================================

    /**
     * GET /api/v1/marketplace/partners — Liste les partenaires vérifiés.
     *
     * @response 200 { data: MarketplacePartner[] }
     */
    public function listPartners(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'sometimes|in:notaire,avocat,diagnostiqueur,architecte,financement,assurance',
            'city' => 'sometimes|string|max:100',
        ]);

        $partners = MarketplacePartner::verified()
            ->when($request->input('type'), fn($q, $t) => $q->byType($t))
            ->when($request->input('city'), fn($q, $c) => $q->inCity($c))
            ->orderByDesc('is_featured')
            ->orderByDesc('average_rating')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $partners]);
    }

    /**
     * GET /api/v1/marketplace/partners/{slug} — Détail d'un partenaire.
     */
    public function showPartner(string $slug): JsonResponse
    {
        $partner = MarketplacePartner::verified()->where('slug', $slug)->firstOrFail();

        return response()->json(['success' => true, 'data' => $partner]);
    }

    /**
     * POST /api/v1/marketplace/partners/{partner}/contact — Envoyer un lead.
     */
    public function contactPartner(Request $request, MarketplacePartner $partner): JsonResponse
    {
        $request->validate([
            'contact_name'  => 'required|string|max:100',
            'contact_phone' => 'required|string',
            'contact_email' => 'sometimes|email',
            'message'       => 'required|string|min:10|max:2000',
            'property_id'   => 'sometimes|uuid|exists:properties,id',
        ]);

        $lead = MarketplaceLead::create([
            'partner_id'    => $partner->id,
            'sender_id'     => auth()->id(),
            'property_id'   => $request->input('property_id'),
            'contact_name'  => $request->input('contact_name'),
            'contact_phone' => $request->input('contact_phone'),
            'contact_email' => $request->input('contact_email'),
            'message'       => $request->input('message'),
        ]);

        $partner->increment('leads_count');

        return response()->json([
            'success' => true,
            'message' => "Votre demande a été envoyée à {$partner->business_name}. Ils vous contacteront rapidement.",
            'data'    => ['lead_id' => $lead->id],
        ], 201);
    }

    // =========================================================================
    // GET /api/v1/boost/prices
    // =========================================================================

    /**
     * Retourne le catalogue de prix des boosts.
     *
     * @response 200 { data: { boosts: [], credits_available: int } }
     */
    public function boostPrices(): JsonResponse
    {
        $subscription = UserSubscription::active()
            ->where('user_id', auth()->id())
            ->with('plan')
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'boosts' => [
                    ['type' => 'featured',    'label' => 'Bien en vedette',       'durations' => [['days' => 7, 'price' => 5000], ['days' => 14, 'price' => 9000],  ['days' => 30, 'price' => 18000]]],
                    ['type' => 'highlighted', 'label' => 'Mise en avant colorée', 'durations' => [['days' => 7, 'price' => 3000], ['days' => 14, 'price' => 5500],  ['days' => 30, 'price' => 10000]]],
                    ['type' => 'urgent',      'label' => 'Badge URGENT',          'durations' => [['days' => 7, 'price' => 2000], ['days' => 14, 'price' => 3500],  ['days' => 30, 'price' => 7000]]],
                    ['type' => 'refresh',     'label' => 'Remise à neuf',         'durations' => [['days' => 1, 'price' => 500],  ['days' => 3,  'price' => 1200],  ['days' => 7,  'price' => 2500]]],
                ],
                'currency'         => 'XAF',
                'credits_available'=> $subscription?->boost_credits_remaining ?? 0,
                'plan_name'        => $subscription?->plan->name ?? 'Gratuit',
            ],
        ]);
    }
}
