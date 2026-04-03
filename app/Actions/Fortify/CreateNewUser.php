<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => 'required|in:client,owner',
            'accept_terms' => 'required|accepted',
        ])->validate();

        $firstName = $input['first_name'] ?? null;
        $lastName = $input['last_name'] ?? null;

        if (! $firstName || ! $lastName) {
            [$firstName, $lastName] = array_pad(explode(' ', $input['name'] ?? ''), 2, '');
        }

        return User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $input['email'],
            'password_hash' => $input['password'],
            'role' => $input['role'],
            'kyc_status' => 'pending',
            'is_active' => true,
            'is_verified' => false,
            'subscription_tier' => 'free',
            'preferred_language' => 'fr',
            'timezone' => 'Africa/Douala',
            'notification_preferences' => [
                'email' => true,
                'sms' => false,
                'push' => true,
            ],
            'privacy_settings' => [
                'profile_visibility' => 'public',
                'contact_sharing' => 'verified_users',
            ],
        ]);
    }
}
