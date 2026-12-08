<?php

use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Settings\LearningProfileController;
use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SessionsController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');

    Route::get('settings/preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
    Route::put('settings/preferences', [PreferencesController::class, 'update'])->name('preferences.update');

    Route::get('settings/learning-profile', [LearningProfileController::class, 'edit'])->name('learning-profile.edit');
    Route::put('settings/learning-profile', [LearningProfileController::class, 'update'])->name('learning-profile.update');

    Route::get('settings/sessions', [SessionsController::class, 'index'])->name('sessions.index');
    Route::delete('settings/sessions/others', [SessionsController::class, 'destroyOthers'])->middleware('throttle:6,1')->name('sessions.destroy-others');
    Route::delete('settings/sessions/{key}', [SessionsController::class, 'destroy'])->where('key', '[a-f0-9]{64}')->name('sessions.destroy');
    Route::delete('settings/devices/{uuid}', [SessionsController::class, 'revokeDevice'])->whereUuid('uuid')->name('devices.revoke');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
        Route::post('invitations', [InvitationController::class, 'store'])->middleware('throttle:20,1')->name('invitations.store');
        Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
