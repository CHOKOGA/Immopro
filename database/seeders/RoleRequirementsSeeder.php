<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleRequirementsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $requirements = [
            // Acheteur / Locataire
            [
                'role' => 'client',
                'requirements' => [
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'identity_info',
                        'requirement_name' => 'Informations d\'identité',
                        'description' => 'Prénom, nom, email et téléphone',
                        'is_required' => true,
                        'priority' => 'critical',
                        'validation_rules' => json_encode([
                            'first_name' => 'required|string|max:100',
                            'last_name' => 'required|string|max:100',
                            'email' => 'required|email|unique:users',
                            'phone' => 'required|string|max:20'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'search_preferences',
                        'requirement_name' => 'Préférences de recherche',
                        'description' => 'Type de recherche (achat, location, investissement)',
                        'is_required' => false,
                        'priority' => 'medium'
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'budget_range',
                        'requirement_name' => 'Budget souhaité',
                        'description' => 'Tranche de budget pour l\'achat ou la location',
                        'is_required' => false,
                        'priority' => 'medium'
                    ]
                ]
            ],
            
            // Propriétaire
            [
                'role' => 'owner',
                'requirements' => [
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'identity_info',
                        'requirement_name' => 'Informations personnelles',
                        'description' => 'Prénom, nom, contact complet',
                        'is_required' => true,
                        'priority' => 'critical',
                        'validation_rules' => json_encode([
                            'first_name' => 'required|string|max:100',
                            'last_name' => 'required|string|max:100',
                            'email' => 'required|email|unique:users',
                            'phone' => 'required|string|max:20'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'business_type',
                        'requirement_name' => 'Type de propriétaire',
                        'description' => 'Particulier ou professionnel',
                        'is_required' => true,
                        'priority' => 'high'
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'company_info',
                        'requirement_name' => 'Informations entreprise (si professionnel)',
                        'description' => 'Nom de l\'entreprise, numéro d\'enregistrement',
                        'is_required' => false,
                        'priority' => 'medium',
                        'validation_rules' => json_encode([
                            'company_name' => 'required_if:business_type,company|string|max:255',
                            'company_registration' => 'required_if:business_type,company|string|max:100'
                        ])
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'id_document',
                        'requirement_name' => 'Pièce d\'identité',
                        'description' => 'CNI, passeport ou permis de conduire',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'proof_of_address',
                        'requirement_name' => 'Justificatif de domicile',
                        'description' => 'Facture de services publics ou quittance de loyer',
                        'is_required' => true,
                        'priority' => 'high'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'property_deed',
                        'requirement_name' => 'Attestation de propriété',
                        'description' => 'Titre de propriété pour au moins un bien',
                        'is_required' => true,
                        'priority' => 'high'
                    ]
                ]
            ],
            
            // Conseiller Juridique
            [
                'role' => 'legal_advisor',
                'requirements' => [
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'identity_info',
                        'requirement_name' => 'Informations professionnelles',
                        'description' => 'Nom complet, contacts professionnels',
                        'is_required' => true,
                        'priority' => 'critical',
                        'validation_rules' => json_encode([
                            'first_name' => 'required|string|max:100',
                            'last_name' => 'required|string|max:100',
                            'email' => 'required|email|unique:users',
                            'phone' => 'required|string|max:20',
                            'professional_title' => 'required|string|max:100'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'bar_registration',
                        'requirement_name' => 'Numéro d\'inscription au barreau',
                        'description' => 'Numéro d\'inscription valide au barreau ou à l\'ordre',
                        'is_required' => true,
                        'priority' => 'critical',
                        'validation_rules' => json_encode([
                            'bar_number' => 'required|string|max:50'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'specialization',
                        'requirement_name' => 'Spécialisation',
                        'description' => 'Droit immobilier, urbanisme, copropriété, etc.',
                        'is_required' => true,
                        'priority' => 'high'
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'experience_info',
                        'requirement_name' => 'Expérience professionnelle',
                        'description' => 'Années d\'expérience et domaines d\'expertise',
                        'is_required' => false,
                        'priority' => 'medium',
                        'validation_rules' => json_encode([
                            'experience_years' => 'integer|min:0|max:50'
                        ])
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'diploma',
                        'requirement_name' => 'Diplôme de droit',
                        'description' => 'Diplôme en droit ou équivalent',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'bar_certificate',
                        'requirement_name' => 'Certificat d\'inscription',
                        'description' => 'Certificat d\'inscription au barreau/ordre',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'professional_insurance',
                        'requirement_name' => 'Assurance professionnelle',
                        'description' => 'Assurance responsabilité civile professionnelle',
                        'is_required' => true,
                        'priority' => 'high'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'competency_certificate',
                        'requirement_name' => 'Attestation de compétence',
                        'description' => 'Attestation de compétence en droit immobilier',
                        'is_required' => false,
                        'priority' => 'medium'
                    ]
                ]
            ],
            
            // Agence (utilise le rôle owner avec business_type = 'company')
            [
                'role' => 'owner',
                'requirements' => [
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'company_info',
                        'requirement_name' => 'Informations de l\'agence',
                        'description' => 'Nom, enregistrement, informations fiscales',
                        'is_required' => true,
                        'priority' => 'critical',
                        'validation_rules' => json_encode([
                            'company_name' => 'required|string|max:255',
                            'company_registration' => 'required|string|max:100',
                            'tax_id' => 'required|string|max:50',
                            'business_type' => 'required|in:company'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'representative_info',
                        'requirement_name' => 'Représentant légal',
                        'description' => 'Nom et coordonnées du responsable',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'agency_size',
                        'requirement_name' => 'Taille de l\'agence',
                        'description' => 'Nombre d\'agents et employés',
                        'is_required' => false,
                        'priority' => 'medium',
                        'validation_rules' => json_encode([
                            'agent_count' => 'integer|min:1'
                        ])
                    ],
                    [
                        'requirement_type' => 'field',
                        'requirement_key' => 'service_area',
                        'requirement_name' => 'Zone d\'intervention',
                        'description' => 'Villes et régions couvertes',
                        'is_required' => false,
                        'priority' => 'medium'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'business_registration',
                        'requirement_name' => 'Registre de commerce',
                        'description' => 'Document officiel d\'enregistrement de l\'entreprise',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'professional_license',
                        'requirement_name' => 'Agréation professionnelle',
                        'description' => 'Licence ou agrément pour exercice immobilier',
                        'is_required' => true,
                        'priority' => 'critical'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'rc_pro_insurance',
                        'requirement_name' => 'Assurance RC Pro',
                        'description' => 'Assurance responsabilité civile professionnelle',
                        'is_required' => true,
                        'priority' => 'high'
                    ],
                    [
                        'requirement_type' => 'document',
                        'requirement_key' => 'tax_clearance',
                        'requirement_name' => 'Situation fiscale',
                        'description' => 'Attestation de régularité fiscale',
                        'is_required' => true,
                        'priority' => 'high'
                    ]
                ]
            ]
        ];

        foreach ($requirements as $roleData) {
            $role = $roleData['role'];
            
            foreach ($roleData['requirements'] as $requirement) {
                DB::table('role_requirements')->insert(array_merge([
                    'id' => Str::uuid(),
                    'role' => $role,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $requirement));
            }
        }
    }
}
