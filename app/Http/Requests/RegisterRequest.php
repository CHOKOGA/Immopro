<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de l'inscription.
 * Au moins un identifiant (email OU téléphone) est requis.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'first_name'         => 'required|string|max:60',
            'last_name'          => 'required|string|max:60',
            // Au moins email ou phone_number est requis
            'email'              => 'required_without:phone_number|nullable|email|max:255',
            'phone_number'       => 'required_without:email|nullable|string|regex:/^\+[1-9]\d{7,14}$/|max:20',
            'password'           => 'required|string|min:8|confirmed',
            'country_code'       => 'sometimes|string|size:2',
            'preferred_language' => 'sometimes|in:fr,en',
            'role'               => 'sometimes|in:buyer,owner,agency',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without'        => 'Un email ou un numéro de téléphone est requis.',
            'phone_number.required_without'  => 'Un email ou un numéro de téléphone est requis.',
            'phone_number.regex'             => 'Le numéro doit être au format international (ex: +237600000000).',
            'password.confirmed'             => 'La confirmation du mot de passe ne correspond pas.',
            'password.min'                   => 'Le mot de passe doit contenir au moins 8 caractères.',
        ];
    }
}
