<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvitationStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-invitations') ?? false;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'role' => ['required', Rule::in([User::ROLE_LEARNER, User::ROLE_ADMIN])],
        ];
    }
}
