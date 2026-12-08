<?php

namespace App\Domain\Adaptive;

use App\Models\ExerciseAttempt;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ErrorPatternAnalyzer
{
    public const LABELS = [
        'wrong_choice' => 'Opción incorrecta',
        'numeric_wrong' => 'Resultado numérico incorrecto',
        'sign_error' => 'Error de signo',
        'percent_scale_error' => 'Escala de porcentaje (×100)',
        'order_of_magnitude_error' => 'Orden de magnitud',
        'text_mismatch' => 'Respuesta escrita distinta',
        'sequence_rule_misread' => 'Regla de la secuencia mal identificada',
        'mismatched_pair' => 'Relaciones incorrectas',
        'wrong_order' => 'Orden incorrecto',
        'constraint_violated' => 'Restricción no respetada',
        'recall_error' => 'Error de memoria',
        'reverse_order_error' => 'Error al invertir',
        'trace_error' => 'Error de trazado',
        'bug_not_located' => 'Error no localizado',
        'wrong_fix' => 'Corrección incorrecta',
        'code_blank_wrong' => 'Hueco de código incorrecto',
        'grammar_form_wrong' => 'Forma gramatical incorrecta',
        'reading_detail_missed' => 'Detalle de lectura no captado',
        'rubric_incomplete' => 'Respuesta incompleta según la rúbrica',
        'judged_true_as_false' => 'Juzgó falso algo verdadero',
        'judged_false_as_true' => 'Juzgó verdadero algo falso',
        'missing_choice' => 'Faltó marcar opciones correctas',
    ];

    /** @return list<array{tag: string, label: string, count: int, share: float, skills: list<string>, topics: list<string>}> */
    public function topPatterns(User $user, ?Skill $skill = null, int $days = 30, int $limit = 8): array
    {
        $base = ExerciseAttempt::query()
            ->join('exercises', 'exercises.id', '=', 'exercise_attempts.exercise_id')
            ->join('topics', 'topics.id', '=', 'exercises.topic_id')
            ->join('skills', 'skills.id', '=', 'exercises.skill_id')
            ->where('exercise_attempts.user_id', $user->id)
            ->where('exercise_attempts.created_at', '>=', now()->subDays($days))
            ->where('exercise_attempts.evaluation_status', 'graded')
            ->when($skill, fn ($q) => $q->where('exercises.skill_id', $skill->id));

        $wrongTotal = (clone $base)->where('exercise_attempts.is_correct', false)->count();
        if ($wrongTotal === 0) {
            return [];
        }

        return (clone $base)
            ->where('exercise_attempts.is_correct', false)
            ->whereNotNull('exercise_attempts.mistake_tag')
            ->groupBy('exercise_attempts.mistake_tag')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->limit($limit)
            ->selectRaw('exercise_attempts.mistake_tag as tag, COUNT(*) as total, GROUP_CONCAT(DISTINCT skills.name SEPARATOR "|") as skill_names, GROUP_CONCAT(DISTINCT topics.name SEPARATOR "|") as topic_names')
            ->get()
            ->map(fn ($row) => [
                'tag' => $row->tag,
                'label' => self::LABELS[$row->tag] ?? str_replace('_', ' ', ucfirst($row->tag)),
                'count' => (int) $row->total,
                'share' => round($row->total / $wrongTotal, 3),
                'skills' => array_slice(explode('|', (string) $row->skill_names), 0, 3),
                'topics' => array_slice(explode('|', (string) $row->topic_names), 0, 3),
            ])->all();
    }
}
