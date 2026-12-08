<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LearningProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'primary_language' => ['required', Rule::in(['es', 'en'])],
            'english_level' => ['nullable', Rule::in(['A1', 'A1-A2', 'A2', 'B1', 'B2', 'C1', 'C2'])],
            'professional_interest' => ['nullable', 'string', 'max:255'],
            'current_technologies' => ['nullable', 'array', 'max:30'],
            'current_technologies.*' => ['string', 'max:40'],
            'technical_goal' => ['nullable', 'string', 'max:255'],
            'future_interests' => ['nullable', 'array', 'max:30'],
            'future_interests.*' => ['string', 'max:60'],
            'learning_preferences' => ['nullable', 'array', 'max:20'],
            'learning_preferences.*' => ['string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
