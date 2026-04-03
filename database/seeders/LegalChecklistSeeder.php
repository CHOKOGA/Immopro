<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder : Points de la checklist de révision juridique.
 * Standardise les vérifications effectuées par les conseillers.
 */
class LegalChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // ── Catégorie : Documents ────────────────────────────────────
            ['code' => 'doc_titre_foncier',      'label' => 'Titre foncier présent et valide',               'category' => 'documents', 'is_blocking' => true,  'sort_order' => 1],
            ['code' => 'doc_identite_proprietaire','label' => 'Identité du propriétaire vérifiée',            'category' => 'documents', 'is_blocking' => true,  'sort_order' => 2],
            ['code' => 'doc_non_hypotheque',      'label' => 'Certificat de non-hypothèque fourni',           'category' => 'documents', 'is_blocking' => true,  'sort_order' => 3],
            ['code' => 'doc_plan_cadastral',      'label' => 'Plan cadastral / bornage joint',                'category' => 'documents', 'is_blocking' => false, 'sort_order' => 4],
            ['code' => 'doc_permis_construire',   'label' => 'Permis de construire (si applicable)',          'category' => 'documents', 'is_blocking' => false, 'sort_order' => 5],

            // ── Catégorie : Titre de propriété ───────────────────────────
            ['code' => 'titre_chaine_prop',       'label' => 'Chaîne de propriété sans rupture',              'category' => 'titre', 'is_blocking' => true,  'sort_order' => 10],
            ['code' => 'titre_no_litige',         'label' => 'Absence de litige ou contentieux connu',        'category' => 'titre', 'is_blocking' => true,  'sort_order' => 11],
            ['code' => 'titre_coherence_surface', 'label' => 'Surface déclarée cohérente avec cadastre',      'category' => 'titre', 'is_blocking' => false, 'sort_order' => 12],
            ['code' => 'titre_no_indivision',     'label' => 'Bien hors indivision ou accord co-propriétaires','category' => 'titre', 'is_blocking' => true,  'sort_order' => 13],

            // ── Catégorie : Urbanisme ────────────────────────────────────
            ['code' => 'urb_zone_constructible',  'label' => 'Zone constructible (plan d\'urbanisme)',         'category' => 'urbanisme', 'is_blocking' => true,  'sort_order' => 20],
            ['code' => 'urb_conformite_build',    'label' => 'Construction conforme au permis accordé',       'category' => 'urbanisme', 'is_blocking' => false, 'sort_order' => 21],
            ['code' => 'urb_no_expropriation',    'label' => 'Absence de procédure d\'expropriation',         'category' => 'urbanisme', 'is_blocking' => true,  'sort_order' => 22],

            // ── Catégorie : Fiscal ───────────────────────────────────────
            ['code' => 'fisc_impots_jour',        'label' => 'Impôts fonciers à jour',                        'category' => 'fiscal', 'is_blocking' => false, 'sort_order' => 30],
            ['code' => 'fisc_valeur_coherente',   'label' => 'Valeur déclarée cohérente avec le marché',      'category' => 'fiscal', 'is_blocking' => false, 'sort_order' => 31],

            // ── Catégorie : Bien physique ────────────────────────────────
            ['code' => 'bien_photos_qualite',     'label' => 'Photos de qualité suffisante (min. 5)',          'category' => 'bien', 'is_blocking' => false, 'sort_order' => 40],
            ['code' => 'bien_description_complete','label' => 'Description complète et non trompeuse',         'category' => 'bien', 'is_blocking' => true,  'sort_order' => 41],
            ['code' => 'bien_prix_coherent',      'label' => 'Prix cohérent avec les références du marché',   'category' => 'bien', 'is_blocking' => false, 'sort_order' => 42],
        ];

        foreach ($items as $item) {
            DB::table('legal_checklist_items')->updateOrInsert(
                ['code' => $item['code']],
                array_merge($item, ['created_at' => now(), 'updated_at' => now()])
            );
        }

        $this->command->info('✅ ' . count($items) . ' points de checklist créés.');
    }
}
