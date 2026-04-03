<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

/**
 * Seeder : Types de documents requis pour le marché immobilier africain francophone.
 * Adaptés aux exigences juridiques du Cameroun, Côte d'Ivoire, Sénégal, etc.
 */
class DocumentTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            // ── Documents obligatoires pour la VENTE ─────────────────────
            [
                'code'              => 'titre_foncier',
                'label'             => 'Titre foncier',
                'description'       => 'Document officiel attestant la propriété foncière délivré par le cadastre.',
                'listing_type'      => 'sale',
                'is_required'       => true,
                'sort_order'        => 1,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg', 'image/png'],
                'max_size_bytes'    => 10485760, // 10 Mo
            ],
            [
                'code'              => 'certificat_propriete',
                'label'             => 'Certificat de propriété notarié',
                'description'       => 'Acte notarié certifiant la chaîne de propriété du bien.',
                'listing_type'      => 'sale',
                'is_required'       => true,
                'sort_order'        => 2,
                'allowed_mime_types'=> ['application/pdf'],
                'max_size_bytes'    => 10485760,
            ],
            [
                'code'              => 'plan_cadastral',
                'label'             => 'Plan cadastral / Plan de bornage',
                'description'       => 'Plan officiel délimitant les bornes du terrain ou de l\'immeuble.',
                'listing_type'      => 'sale',
                'is_required'       => true,
                'sort_order'        => 3,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg', 'image/png'],
                'max_size_bytes'    => 20971520, // 20 Mo (plans HD)
            ],
            [
                'code'              => 'permis_construire',
                'label'             => 'Permis de construire',
                'description'       => 'Autorisation administrative de construction délivrée par la mairie.',
                'listing_type'      => 'sale',
                'is_required'       => false,
                'sort_order'        => 4,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg'],
                'max_size_bytes'    => 10485760,
            ],
            [
                'code'              => 'certificat_conformite',
                'label'             => 'Certificat de conformité',
                'description'       => 'Attestation que la construction est conforme au permis accordé.',
                'listing_type'      => 'sale',
                'is_required'       => false,
                'sort_order'        => 5,
                'allowed_mime_types'=> ['application/pdf'],
                'max_size_bytes'    => 10485760,
            ],
            [
                'code'              => 'etat_hypothecaire',
                'label'             => 'État hypothécaire / Certificat de non-hypothèque',
                'description'       => 'Document attestant l\'absence de charges hypothécaires sur le bien.',
                'listing_type'      => 'sale',
                'is_required'       => true,
                'sort_order'        => 6,
                'allowed_mime_types'=> ['application/pdf'],
                'max_size_bytes'    => 5242880, // 5 Mo
            ],

            // ── Documents obligatoires pour la LOCATION ───────────────────
            [
                'code'              => 'justificatif_propriete_location',
                'label'             => 'Justificatif de propriété (location)',
                'description'       => 'Titre foncier ou bail emphytéotique autorisant la mise en location.',
                'listing_type'      => 'rent',
                'is_required'       => true,
                'sort_order'        => 1,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg', 'image/png'],
                'max_size_bytes'    => 10485760,
            ],
            [
                'code'              => 'bail_type',
                'label'             => 'Modèle de bail locatif',
                'description'       => 'Contrat de bail conforme à la législation locale.',
                'listing_type'      => 'rent',
                'is_required'       => false,
                'sort_order'        => 2,
                'allowed_mime_types'=> ['application/pdf'],
                'max_size_bytes'    => 5242880,
            ],

            // ── Documents KYC du propriétaire (vente + location) ─────────
            [
                'code'              => 'cni_proprietaire',
                'label'             => 'Carte Nationale d\'Identité (propriétaire)',
                'description'       => 'CNI ou passeport en cours de validité du propriétaire.',
                'listing_type'      => 'both',
                'is_required'       => true,
                'sort_order'        => 10,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg', 'image/png'],
                'max_size_bytes'    => 5242880,
            ],
            [
                'code'              => 'justificatif_domicile',
                'label'             => 'Justificatif de domicile',
                'description'       => 'Facture d\'eau, d\'électricité ou relevé bancaire récent (- 3 mois).',
                'listing_type'      => 'both',
                'is_required'       => false,
                'sort_order'        => 11,
                'allowed_mime_types'=> ['application/pdf', 'image/jpeg', 'image/png'],
                'max_size_bytes'    => 5242880,
            ],
            [
                'code'              => 'statuts_societe',
                'label'             => 'Statuts de société / RCCM',
                'description'       => 'Requis si le propriétaire est une personne morale.',
                'listing_type'      => 'both',
                'is_required'       => false,
                'sort_order'        => 12,
                'allowed_mime_types'=> ['application/pdf'],
                'max_size_bytes'    => 10485760,
            ],
        ];

        foreach ($types as $type) {
            DocumentType::updateOrCreate(['code' => $type['code']], $type);
        }

        $this->command->info('✅ ' . count($types) . ' types de documents créés.');
    }
}
