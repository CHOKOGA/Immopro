<?php

namespace App\Services;

use App\Models\User;
use App\Models\RoleRequirement;
use App\Models\RoleDocument;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RoleValidationService
{
    /**
     * Valide les données d'inscription selon le rôle
     */
    public static function validateRegistration(array $data, string $role): array
    {
        $requirements = RoleRequirement::getForRole($role);
        $errors = [];
        $validatedData = [];

        foreach ($requirements as $requirement) {
            if ($requirement->requirement_type === 'field') {
                $fieldErrors = self::validateField($data, $requirement);
                if (!empty($fieldErrors)) {
                    $errors[$requirement->requirement_key] = $fieldErrors;
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return self::prepareUserData($data, $role);
    }

    /**
     * Valide un champ spécifique selon les règles
     */
    private static function validateField(array $data, RoleRequirement $requirement): array
    {
        $rules = $requirement->getValidationRulesArray();
        $fieldKey = $requirement->requirement_key;

        if (empty($rules) || !isset($data[$fieldKey])) {
            return [];
        }

        $validator = Validator::make(
            [$fieldKey => $data[$fieldKey]],
            [$fieldKey => $rules],
            [],
            [$fieldKey => $requirement->requirement_name]
        );

        if ($validator->fails()) {
            return $validator->errors()->get($fieldKey);
        }

        return [];
    }

    /**
     * Prépare les données utilisateur pour l'inscription
     */
    private static function prepareUserData(array $data, string $role): array
    {
        $userData = [
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'birth_date' => $data['birth_date'] ?? null,
            'gender' => $data['gender'] ?? null,
            'password_hash' => bcrypt($data['password']),
            'password_confirmation' => $data['password_confirmation'] ?? null,
            'role' => $role,
            'verification_status' => 'pending',
        ];

        // Champs spécifiques au rôle
        if ($role === 'owner') {
            $userData['business_type'] = $data['business_type'] ?? 'individual';
            if ($data['business_type'] === 'company') {
                $userData['company_name'] = $data['company_name'] ?? null;
                $userData['company_registration'] = $data['company_registration'] ?? null;
                $userData['tax_id'] = $data['tax_id'] ?? null;
                $userData['agent_count'] = $data['agent_count'] ?? null;
            }
        }

        if ($role === 'legal_advisor') {
            $userData['professional_title'] = $data['professional_title'] ?? 'Conseiller Juridique';
            $userData['bar_number'] = $data['bar_number'] ?? null;
            $userData['specialization'] = $data['specialization'] ?? null;
            $userData['experience_years'] = $data['experience_years'] ?? null;
        }

        // Préférences pour tous les rôles
        if (isset($data['search_preferences'])) {
            $userData['search_preferences'] = $data['search_preferences'];
        }

        if (isset($data['budget_min'])) {
            $userData['budget_min'] = $data['budget_min'];
        }

        if (isset($data['budget_max'])) {
            $userData['budget_max'] = $data['budget_max'];
        }

        return $userData;
    }

    /**
     * Vérifie si un utilisateur a complété toutes les exigences
     */
    public static function checkUserCompliance(User $user): array
    {
        $requirements = RoleRequirement::getRequiredForRole($user->role);
        $compliance = [
            'is_compliant' => true,
            'missing_requirements' => [],
            'pending_documents' => [],
            'rejected_documents' => [],
        ];

        foreach ($requirements as $requirement) {
            if ($requirement->requirement_type === 'document') {
                $document = $user->roleDocuments()
                    ->where('document_type', $requirement->requirement_key)
                    ->where('status', 'approved')
                    ->first();

                if (!$document) {
                    $compliance['missing_requirements'][] = $requirement->requirement_name;
                    $compliance['is_compliant'] = false;
                }
            }
        }

        // Vérifier les documents en attente
        $pendingDocuments = $user->roleDocuments()
            ->whereIn('status', ['pending', 'under_review'])
            ->get();

        foreach ($pendingDocuments as $doc) {
            $requirement = RoleRequirement::where('requirement_key', $doc->document_type)
                ->where('role', $user->role)
                ->first();
            
            if ($requirement) {
                $compliance['pending_documents'][] = $requirement->requirement_name;
            }
        }

        // Vérifier les documents rejetés
        $rejectedDocuments = $user->roleDocuments()
            ->where('status', 'rejected')
            ->get();

        foreach ($rejectedDocuments as $doc) {
            $requirement = RoleRequirement::where('requirement_key', $doc->document_type)
                ->where('role', $user->role)
                ->first();
            
            if ($requirement) {
                $compliance['rejected_documents'][] = [
                    'requirement' => $requirement->requirement_name,
                    'reason' => $doc->rejection_reason
                ];
            }
        }

        return $compliance;
    }

    /**
     * Obtient la liste des documents requis pour un rôle
     */
    public static function getRequiredDocuments(string $role): array
    {
        $documents = RoleRequirement::getDocumentsForRole($role)
            ->where('is_required', true)
            ->map(function ($requirement) {
                return [
                    'key' => $requirement->requirement_key,
                    'name' => $requirement->requirement_name,
                    'description' => $requirement->description,
                    'priority' => $requirement->priority,
                ];
            })
            ->toArray();

        return $documents;
    }

    /**
     * Obtient la liste des champs requis pour un rôle
     */
    public static function getRequiredFields(string $role): array
    {
        $fields = RoleRequirement::getFieldsForRole($role)
            ->where('is_required', true)
            ->map(function ($requirement) {
                return [
                    'key' => $requirement->requirement_key,
                    'name' => $requirement->requirement_name,
                    'description' => $requirement->description,
                    'validation_rules' => $requirement->getValidationRulesArray(),
                    'priority' => $requirement->priority,
                ];
            })
            ->toArray();

        return $fields;
    }

    /**
     * Crée les préférences utilisateur par défaut selon le rôle
     */
    public static function createDefaultPreferences(User $user): void
    {
        $preferences = [
            'user_id' => $user->id,
            'email_notifications' => true,
            'sms_notifications' => false,
            'push_notifications' => true,
            'profile_visibility' => 'registered_only',
            'show_contact_info' => false,
            'allow_direct_messages' => true,
        ];

        // Préférences spécifiques au rôle
        if ($user->role === 'client') {
            $preferences['search_purpose'] = 'all';
            $preferences['property_types'] = json_encode(['apartment', 'house']);
            $preferences['notification_types'] = json_encode(['new_properties', 'price_changes', 'messages']);
        } elseif ($user->role === 'owner') {
            $preferences['services_offered'] = json_encode(['property_management', 'sales']);
            $preferences['target_markets'] = json_encode(['residential', 'commercial']);
            $preferences['notification_types'] = json_encode(['inquiries', 'reservations', 'payments']);
        } elseif ($user->role === 'legal_advisor') {
            $preferences['services_offered'] = json_encode(['legal_advice', 'document_review']);
            $preferences['notification_types'] = json_encode(['new_documents', 'review_requests']);
        }

        $user->userPreferences()->firstOrCreate(['user_id' => $user->id], $preferences);
    }
}
