<?php

namespace Database\Seeders;

use App\Domain\Assessment\BaselineService;
use App\Domain\Identity\UserProvisioner;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Initial learning profile of the project owner (PROJECT_MASTER_PROMPT §5).
 *
 * Usage: OWNER_EMAIL=you@example.com php artisan db:seed --class=OwnerProfileSeeder
 * The account itself is created with `php artisan cognitive:create-owner` (password is prompted, never seeded).
 */
class OwnerProfileSeeder extends Seeder
{
    /** Internal scores of an experimental external evaluation. NOT IQ, percentiles or diagnoses. */
    public const BASELINE = [
        'attention' => 71,
        'verbal_reasoning' => 57,
        'spatial_3d' => 51,
        'abstract_reasoning' => 49,
        'processing_speed' => 45,
        'working_memory' => 33,
        'spatial_2d' => 27,
        'visual_memory' => 25,
        'mathematics' => 24,
        'critical_thinking' => 20,
        'logical_reasoning' => 12,
        'computational_thinking' => 5,
    ];

    /**
     * Form A of the external evaluation (4 Dec 2026), as reported in its PDF: score ± standard error, correct answers,
     * highest level with a correct answer. Official baseline (decision D1); see docs/PERSONAL_COGNITIVE_PROFILE.md.
     */
    public const FORM_A = [
        'logical_reasoning' => ['se' => 11, 'correct' => 3, 'items' => 8, 'max_level' => 1],
        'abstract_reasoning' => ['se' => 13, 'correct' => 6, 'items' => 8, 'max_level' => 2],
        'mathematics' => ['se' => 10, 'correct' => 4, 'items' => 9, 'max_level' => 2],
        'verbal_reasoning' => ['se' => 21, 'correct' => 6, 'items' => 8, 'max_level' => 2],
        'spatial_2d' => ['se' => 13, 'correct' => 5, 'items' => 8, 'max_level' => 2],
        'spatial_3d' => ['se' => 16, 'correct' => 5, 'items' => 8, 'max_level' => 3],
        'working_memory' => ['se' => 11, 'correct' => 4, 'items' => 8, 'max_level' => 2],
        'visual_memory' => ['se' => 11, 'correct' => 4, 'items' => 8, 'max_level' => 1],
        'attention' => ['se' => 16, 'correct' => 6, 'items' => 8, 'max_level' => 4],
        'processing_speed' => ['correct' => 53, 'items' => 64, 'note' => 'Bloque de cambio de regla: 8/16.'],
        'critical_thinking' => ['se' => 12, 'correct' => 3, 'items' => 8, 'max_level' => 1],
        'computational_thinking' => ['se' => 9, 'correct' => 1, 'items' => 8, 'max_level' => 1, 'note' => '≈ 90 s por ítem; 6 errores de razonamiento.'],
    ];

    /** Conditions of Form A (decision D15). */
    public const FORM_A_CONDITIONS = [
        'source' => 'Evaluación cognitiva externa, Forma A (PDF del propietario)',
        'date' => '2026-12-04',
        'form' => 'A',
        'items' => 89,
        'speed_trials' => 64,
        'correct' => 47,
        'global_index' => 35,
        'global_index_without_speed' => 34,
        'accuracy_by_level' => ['1' => '54 %', '2' => '58 %', '3' => '38 %', '4' => '0/1'],
        'effective_minutes' => 63,
        'elapsed_minutes' => 120,
        'tab_leaves' => 14,
        'pauses' => 'Descanso y trabajo, al terminar cada categoría; sin consultas (D15).',
        'external_help' => 'ninguna',
        'error_types' => ['reasoning' => 12, 'attention' => 11, 'conceptual' => 7, 'calculation' => 4, 'retention' => 4],
        'notes' => 'Puntuaciones internas de posición de dificultad (0–100). No son CI, percentiles ni diagnósticos. Cambios < 25 puntos por módulo no son interpretables.',
    ];

    public function run(): void
    {
        $email = config('cognitive.owner_email');
        $user = $email ? User::where('email', strtolower($email))->first() : null;

        if (! $user) {
            $this->command?->warn('OWNER_EMAIL no definido o el usuario no existe. Ejecuta primero: php artisan cognitive:create-owner');

            return;
        }

        $this->applyTo($user);
        $this->command?->info("Perfil inicial aplicado a {$user->email}.");
    }

    public function applyTo(User $user): void
    {
        app(UserProvisioner::class)->ensureDefaults($user);

        $user->profile()->update([
            'primary_language' => 'es',
            'english_level' => 'A1-A2',
            'professional_interest' => 'Desarrollo backend',
            'current_technologies' => ['PHP', 'Laravel', 'JavaScript', 'Vue', 'React'],
            'technical_goal' => 'Transición y crecimiento hacia Java y Spring Boot',
            'future_interests' => ['Arquitectura de software', 'Cloud', 'DevOps', 'Sistemas distribuidos'],
            'learning_preferences' => [
                'Explicación teórica',
                'Ejemplos',
                'Práctica guiada',
                'Comandos detallados',
                'No depender exclusivamente de soluciones generadas por IA',
            ],
        ]);

        $user->settings()->update([
            'training_weekdays' => [1, 2, 3, 4, 5, 6],
            'default_session_minutes' => 30,
            'daily_goal_minutes' => 30,
            'ai_language' => 'es',
        ]);

        app(BaselineService::class)->recordExternalBaseline($user, self::BASELINE, self::FORM_A_CONDITIONS, self::FORM_A);
    }
}
