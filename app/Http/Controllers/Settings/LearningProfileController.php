<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LearningProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearningProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $profile = $request->user()->profile()->firstOrCreate([], ['primary_language' => 'es']);

        return Inertia::render('settings/LearningProfile', [
            'profile' => $profile->only([
                'primary_language', 'english_level', 'professional_interest', 'current_technologies',
                'technical_goal', 'future_interests', 'learning_preferences', 'notes',
            ]),
        ]);
    }

    public function update(LearningProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->profile()->updateOrCreate([], $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perfil de aprendizaje guardado.']);

        return to_route('learning-profile.edit');
    }
}
