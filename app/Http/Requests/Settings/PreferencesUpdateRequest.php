<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreferencesUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'timezone' => ['required', 'string', 'timezone:all'],
            'locale' => ['required', Rule::in(['es', 'en'])],
            'default_session_minutes' => ['required', 'integer', Rule::in(config('cognitive.session_lengths'))],
            'daily_goal_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'training_weekdays' => ['required', 'array', 'min:1', 'max:7'],
            'training_weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'ai_enabled' => ['required', 'boolean'],
            'ai_language' => ['required', Rule::in(['es', 'en'])],
            'guided_mode' => ['required', 'boolean'],
            'no_help_mode' => ['sometimes', 'boolean'],
            'show_timer' => ['required', 'boolean'],
            'reduced_motion' => ['required', 'boolean'],
        ];
    }
}
