<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run role requirements seeder first
        $this->call(RoleRequirementsSeeder::class);

        // Create super admin user
        User::firstOrCreate([
            'email' => 'admin@immopro.com'
        ], [
            'id' => Str::uuid(),
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'password_hash' => Hash::make('password'),
            'role' => 'super_admin',
            'kyc_status' => 'verified',
            'verification_status' => 'verified',
            'verification_completed_at' => now(),
            'is_active' => true,
            'is_verified' => true,
            'email_verified_at' => now(),
            'subscription_tier' => 'enterprise',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'notification_preferences' => json_encode([
                'email' => true,
                'sms' => false,
                'push' => true,
            ]),
            'privacy_settings' => json_encode([
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ]),
        ]);

        // Create test client
        $client = User::firstOrCreate([
            'email' => 'client@immopro.com'
        ], [
            'id' => Str::uuid(),
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'birth_date' => '1990-05-15',
            'gender' => 'male',
            'password_hash' => Hash::make('password'),
            'role' => 'client',
            'kyc_status' => 'pending',
            'verification_status' => 'pending',
            'is_active' => true,
            'is_verified' => false,
            'subscription_tier' => 'free',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'search_preferences' => json_encode([
                'purpose' => 'buy',
                'property_types' => ['apartment', 'house'],
                'budget_max' => 50000000,
                'locations' => ['Douala', 'Yaoundé']
            ]),
            'notification_preferences' => json_encode([
                'email' => true,
                'sms' => false,
                'push' => true,
            ]),
            'privacy_settings' => json_encode([
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ]),
        ]);

        // Create test owner
        $owner = User::firstOrCreate([
            'email' => 'owner@immopro.com'
        ], [
            'id' => Str::uuid(),
            'first_name' => 'Marie',
            'last_name' => 'Martin',
            'birth_date' => '1985-08-22',
            'gender' => 'female',
            'password_hash' => Hash::make('password'),
            'role' => 'owner',
            'kyc_status' => 'pending',
            'verification_status' => 'pending',
            'is_active' => true,
            'is_verified' => false,
            'subscription_tier' => 'basic',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'business_type' => 'individual',
            'company_name' => null,
            'notification_preferences' => json_encode([
                'email' => true,
                'sms' => false,
                'push' => true,
            ]),
            'privacy_settings' => json_encode([
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ]),
        ]);

        // Create test legal advisor
        $legalAdvisor = User::firstOrCreate([
            'email' => 'legal@immopro.com'
        ], [
            'id' => Str::uuid(),
            'first_name' => 'Dr.',
            'last_name' => 'Tchuisseu',
            'birth_date' => '1978-12-10',
            'gender' => 'male',
            'password_hash' => Hash::make('password'),
            'role' => 'legal_advisor',
            'kyc_status' => 'pending',
            'verification_status' => 'pending',
            'is_active' => true,
            'is_verified' => false,
            'subscription_tier' => 'premium',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'professional_title' => 'Avocat',
            'bar_number' => 'BAR2024001',
            'specialization' => 'Droit immobilier, urbanisme',
            'experience_years' => 15,
            'verification_status' => 'pending',
            'notification_preferences' => json_encode([
                'email' => true,
                'sms' => true,
                'push' => true,
            ]),
            'privacy_settings' => json_encode([
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ]),
        ]);

        // Create test agency
        $agency = User::firstOrCreate([
            'email' => 'agence@immopro.com'
        ], [
            'id' => Str::uuid(),
            'first_name' => 'Contact',
            'last_name' => 'Agence',
            'birth_date' => '1982-03-25',
            'gender' => 'other',
            'password_hash' => Hash::make('password'),
            'role' => 'owner',
            'kyc_status' => 'pending',
            'verification_status' => 'pending',
            'is_active' => true,
            'is_verified' => false,
            'subscription_tier' => 'premium',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'business_type' => 'company',
            'company_name' => 'ImmoPro Agency',
            'company_registration' => 'RC-DOU-2024-001',
            'tax_id' => 'TX-2024-IMMO-001',
            'agent_count' => 5,
            'service_area' => json_encode(['Douala', 'Yaoundé', 'Bafoussam']),
            'notification_preferences' => json_encode([
                'email' => true,
                'sms' => true,
                'push' => true,
            ]),
            'privacy_settings' => json_encode([
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ]),
        ]);

        // Create default preferences for each user
        \App\Services\RoleValidationService::createDefaultPreferences($client);
        \App\Services\RoleValidationService::createDefaultPreferences($owner);
        \App\Services\RoleValidationService::createDefaultPreferences($legalAdvisor);
        \App\Services\RoleValidationService::createDefaultPreferences($agency);
    }
}
