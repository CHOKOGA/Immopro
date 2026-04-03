<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'media' => ['required', 'array', 'max:10'],
            'media.*' => [
                'required',
                'file',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:10240', // 10MB max per file
            ],
            'media_type' => ['nullable', 'string', Rule::in(['photo', 'video', 'document'])],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
