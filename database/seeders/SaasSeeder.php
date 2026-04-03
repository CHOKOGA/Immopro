<?php

namespace Database\Seeders;

use App\Models\CommissionConfig;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * Seeder : Plans SaaS et configuration des commissions.
 * Adapté au marché immobilier africain (XAF — Franc CFA).
 */
class SaasSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPlans();
        $this->seedCommissionConfigs();

        $this->command->info('✅ Plans SaaS et commissions créés.');
    }

    private function seedPlans(): void
    {
        $plans = [
            // ── Plan Gratuit ───────────────────────────────────────────────
            [
                'code'                      => 'free',
                'name'                      => 'Plan Gratuit',
                'description'               => 'Démarrez gratuitement avec les essentiels.',
                'target_role'               => 'owner',
                'price_monthly'             => 0,
                'price_yearly'              => 0,
                'max_properties'            => 3,
                'max_photos_per_property'   => 5,
                'max_videos_per_property'   => 0,
                'max_agents'                => 1,
                'boost_credits_monthly'     => 0,
                'has_analytics'             => false,
                'has_priority_review'       => false,
                'has_api_access'            => false,
                'has_dedicated_support'     => false,
                'trial_days'                => 0,
                'commission_discount_pct'   => 0,
                'sort_order'                => 1,
                'features' => [
                    '3 annonces simultanées',
                    '5 photos par annonce',
                    'Validation juridique standard',
                    'Réservations illimitées',
                    'Support communautaire',
                ],
            ],

            // ── Plan Premium ───────────────────────────────────────────────
            [
                'code'                      => 'premium',
                'name'                      => 'Plan Premium',
                'description'               => 'Pour les propriétaires actifs souhaitant maximiser leur visibilité.',
                'target_role'               => 'owner',
                'price_monthly'             => 15_000,   // 15 000 XAF/mois
                'price_yearly'              => 150_000,  // 2 mois offerts
                'max_properties'            => 10,
                'max_photos_per_property'   => 20,
                'max_videos_per_property'   => 2,
                'max_agents'                => 1,
                'boost_credits_monthly'     => 3,         // 3 boosts offerts/mois
                'has_analytics'             => true,
                'has_priority_review'       => true,      // validation sous 12h
                'has_api_access'            => false,
                'has_dedicated_support'     => false,
                'trial_days'                => 7,
                'commission_discount_pct'   => 0.5,       // 0.5% de remise sur commission
                'sort_order'                => 2,
                'features' => [
                    '10 annonces simultanées',
                    '20 photos · 2 vidéos par annonce',
                    'Validation accélérée sous 12h',
                    '3 boosts de visibilité offerts/mois',
                    'Analytics de performance',
                    'Remise 0.5% sur les commissions',
                    '7 jours d\'essai gratuit',
                    'Support prioritaire',
                ],
            ],

            // ── Plan Agence ────────────────────────────────────────────────
            [
                'code'                      => 'agency',
                'name'                      => 'Plan Agence',
                'description'               => 'Solution complète pour les agences et promoteurs immobiliers.',
                'target_role'               => 'agency',
                'price_monthly'             => 50_000,   // 50 000 XAF/mois
                'price_yearly'              => 480_000,  // 4 mois offerts
                'max_properties'            => -1,        // illimité
                'max_photos_per_property'   => 50,
                'max_videos_per_property'   => 5,
                'max_agents'                => -1,         // agents illimités
                'boost_credits_monthly'     => 10,
                'has_analytics'             => true,
                'has_priority_review'       => true,
                'has_api_access'            => true,
                'has_dedicated_support'     => true,
                'trial_days'                => 14,
                'commission_discount_pct'   => 1.0,       // 1% de remise
                'sort_order'                => 3,
                'features' => [
                    'Annonces illimitées',
                    '50 photos · 5 vidéos par annonce',
                    'Validation prioritaire sous 8h',
                    '10 boosts de visibilité offerts/mois',
                    'Multi-agents illimités',
                    'Accès API REST complet',
                    'Analytics avancées + export',
                    'Remise 1% sur les commissions',
                    'Gestionnaire de compte dédié',
                    '14 jours d\'essai gratuit',
                ],
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['code' => $plan['code']], $plan);
        }

        $this->command->info('   3 plans créés (gratuit · premium · agence)');
    }

    private function seedCommissionConfigs(): void
    {
        $configs = [
            // ── Règle générale par défaut (priorité 0) ─────────────────────
            [
                'name'         => 'Commission standard — vente',
                'listing_type' => 'sale',
                'rate'         => 0.0300,  // 3%
                'min_amount'   => 500_000, // min 500 000 XAF de commission
                'max_amount'   => null,
                'priority'     => 0,
                'notes'        => 'Taux de base appliqué à toutes les ventes.',
            ],
            [
                'name'         => 'Commission standard — location',
                'listing_type' => 'rent',
                'rate'         => 0.0500,  // 5% du premier loyer
                'min_amount'   => 50_000,
                'max_amount'   => null,
                'priority'     => 0,
                'notes'        => 'Appliqué au montant du premier mois de loyer.',
            ],

            // ── Taux réduit pour les biens de grand standing (priorité 1) ──
            [
                'name'         => 'Commission grand standing — vente',
                'listing_type' => 'sale',
                'rate'         => 0.0200,  // 2% pour biens > 100M XAF
                'min_amount'   => 1_000_000,
                'max_amount'   => null,
                'priority'     => 1,
                'notes'        => 'Biens de grand standing (> 100M XAF). Appliqué en priorité.',
            ],

            // ── Taux spécial Douala (marché le plus actif) ─────────────────
            [
                'name'         => 'Commission Douala — vente',
                'listing_type' => 'sale',
                'city'         => 'Douala',
                'country_code' => 'CM',
                'rate'         => 0.0250,  // 2.5%
                'min_amount'   => 500_000,
                'max_amount'   => null,
                'priority'     => 2,
                'notes'        => 'Taux préférentiel pour le marché de Douala.',
            ],

            // ── Taux pour les abonnés Premium ──────────────────────────────
            [
                'name'         => 'Commission abonné Premium — vente',
                'listing_type' => 'sale',
                'plan_id'      => 2,  // ID du plan premium (sera mis à jour via code)
                'rate'         => 0.0250,  // 2.5% (remise 0.5%)
                'min_amount'   => 500_000,
                'max_amount'   => null,
                'priority'     => 3,
                'notes'        => 'Taux réduit pour les abonnés Premium.',
            ],
            [
                'name'         => 'Commission abonné Agence — vente',
                'listing_type' => 'sale',
                'plan_id'      => 3,  // ID du plan agence
                'rate'         => 0.0200,  // 2% (remise 1%)
                'min_amount'   => 500_000,
                'max_amount'   => null,
                'priority'     => 4,
                'notes'        => 'Taux réduit pour les abonnés Agence.',
            ],
        ];

        foreach ($configs as $config) {
            CommissionConfig::create($config);
        }

        $this->command->info('   ' . count($configs) . ' règles de commission créées.');
    }
}
