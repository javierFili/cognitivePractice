<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PreferencesUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreferencesController extends Controller
{
    public function edit(Request $request): Response
    {
        $settings = $request->user()->settingsOrDefault();

        return Inertia::render('settings/Preferences', [
            'settings' => $settings->only([
                'timezone', 'locale', 'default_session_minutes', 'daily_goal_minutes', 'training_weekdays',
                'ai_enabled', 'ai_language', 'guided_mode', 'no_help_mode', 'show_timer', 'reduced_motion',
            ]),
            'timezones' => timezone_identifiers_list(),
            'sessionLengths' => config('cognitive.session_lengths'),
        ]);
    }

    public function update(PreferencesUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['training_weekdays'] = collect($data['training_weekdays'])->map(fn ($d) => (int) $d)->sort()->values()->all();

        $request->user()->settingsOrDefault()->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Preferencias guardadas.']);

        return to_route('preferences.edit');
    }
}
