<?php

namespace App\Domain\Export;

use App\Models\AiInteraction;
use App\Models\AssessmentResult;
use App\Models\AttemptFeedback;
use App\Models\EvaluationResponse;
use App\Models\ExerciseAttempt;
use App\Models\LessonView;
use App\Models\SkillEvent;
use App\Models\TransferProbe;
use App\Models\User;
use Generator;

/**
 * Personal data export. Contains only the requesting user's records; secrets (password hash, 2FA secrets,
 * device keys, tokens) are never included. Internal numeric ids are replaced by uuids/codes where possible.
 */
class UserDataExporter
{
    public const FORMAT_VERSION = 3; // v3 (1.2.0): evaluation responses, transfer probes

    public const CSV_COLUMNS = ['attempt_uuid', 'submitted_at', 'exercise_code', 'exercise_type', 'topic', 'mode', 'source',
        'is_correct', 'score', 'difficulty', 'hints_used', 'answer_revealed', 'response_ms', 'active_ms', 'mistake_tag', 'error_category', 'error_source', 'item_mode', 'notes_used',
        'self_explanation', 'session_uuid', 'response'];

    /** @return array<string, mixed> */
    public function toArray(User $user): array
    {
        $user->loadMissing(['profile', 'settings', 'streak']);

        return [
            'format' => 'cognitive-x-export',
            'format_version' => self::FORMAT_VERSION,
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => $user->created_at?->toIso8601String(),
                'timezone' => $user->timezone(),
            ],
            'profile' => $user->profile?->makeHidden(['id', 'user_id'])->toArray(),
            'settings' => $user->settings?->makeHidden(['id', 'user_id'])->toArray(),
            'streak' => $user->streak?->only(['current_days', 'longest_days', 'last_active_on']),
            'programs' => $user->programs()->with(['currentVersion.days', 'goals'])->get()->map(fn ($p) => [
                ...$p->makeHidden(['id', 'user_id', 'current_version_id', 'program_version_id', 'currentVersion', 'goals'])->toArray(),
                'version' => $p->currentVersion?->version,
                'days' => ($p->currentVersion?->days ?? collect())->sortBy('day_number')
                    ->map(fn ($d) => $d->makeHidden(['id', 'program_version_id'])->toArray())->values(),
                'goals' => $p->goals->map(fn ($g) => $g->makeHidden(['id', 'user_id', 'learning_program_id'])->toArray())->values(),
            ])->values(),
            'sessions' => $user->dailySessions()->orderBy('started_at')->get()
                ->map(fn ($s) => $s->makeHidden(['id', 'user_id', 'program_day_id'])->toArray())->values(),
            'attempts' => iterator_to_array($this->attemptRows($user), false),
            'skill_states' => $user->skillStates()->with('skill')->get()->map(fn ($s) => [
                'skill' => $s->skill->code,
                ...$s->makeHidden(['id', 'user_id', 'skill_id', 'skill'])->toArray(),
            ])->values(),
            'topic_states' => $user->topicStates()->with('topic:id,code')->get()->map(fn ($t) => [
                'topic' => $t->topic?->code,
                ...$t->makeHidden(['id', 'user_id', 'topic_id', 'topic'])->toArray(),
            ])->values(),
            'self_classifications' => AttemptFeedback::query()->join('exercise_attempts', 'exercise_attempts.id', '=', 'attempt_feedback.exercise_attempt_id')
                ->where('exercise_attempts.user_id', $user->id)->where('attempt_feedback.kind', 'self_classification')
                ->get(['exercise_attempts.uuid as attempt_uuid', 'attempt_feedback.content'])
                ->map(fn ($f) => ['attempt_uuid' => $f->attempt_uuid, 'category' => $f->content['category'] ?? null])->values(),
            'notebook' => $user->notebookEntries()->with('topic:id,code')->orderBy('id')->get()
                ->map(fn ($n) => ['uuid' => $n->uuid, 'title' => $n->title, 'body' => $n->body, 'topic' => $n->topic?->code,
                    'created_at' => $n->created_at?->toIso8601String(), 'updated_at' => $n->updated_at?->toIso8601String()])->values(),
            'lesson_views' => LessonView::with('lesson.topic:id,code')->where('user_id', $user->id)->orderBy('id')->get()
                ->map(fn ($v) => ['topic' => $v->lesson?->topic?->code, 'views' => $v->views,
                    'first_viewed_at' => $v->first_viewed_at?->toIso8601String(), 'last_viewed_at' => $v->last_viewed_at?->toIso8601String()])->values(),
            'skill_events' => SkillEvent::with('skill')->where('user_id', $user->id)->orderBy('id')->get()->map(fn ($e) => [
                'skill' => $e->skill->code, 'type' => $e->type,
                'mastery_before' => (float) $e->mastery_before, 'mastery_after' => (float) $e->mastery_after,
                'created_at' => $e->created_at?->toIso8601String(),
            ])->values(),
            'adaptive_decisions' => $user->adaptiveDecisions()->orderBy('id')->get()
                ->map(fn ($d) => $d->makeHidden(['id', 'user_id'])->toArray())->values(),
            'assessments' => $user->assessmentAttempts()->with('assessment')->orderBy('id')->get()->map(fn ($a) => [
                'assessment' => $a->assessment?->code,
                ...$a->makeHidden(['id', 'user_id', 'assessment_id', 'assessment'])->toArray(),
                'results' => AssessmentResult::with('skill')->where('assessment_attempt_id', $a->id)->get()->map(fn ($r) => [
                    'skill' => $r->skill?->code, 'raw_score' => (float) $r->raw_score, 'max_score' => (float) $r->max_score,
                    'normalized' => $r->normalized !== null ? (float) $r->normalized : null, 'details' => $r->details,
                ])->values(),
                // Cognitive Evaluation: one row per answered item (empty for other assessments).
                'responses' => EvaluationResponse::where('assessment_attempt_id', $a->id)->orderBy('id')->get()
                    ->map(fn ($r) => $r->makeHidden(['id', 'user_id', 'assessment_attempt_id'])->toArray())->values(),
            ])->values(),
            'transfer_probes' => TransferProbe::with('skill:id,code')->where('user_id', $user->id)->orderBy('id')->get()
                ->map(fn ($p) => ['skill' => $p->skill?->code, ...$p->makeHidden(['id', 'user_id', 'skill_id', 'skill', 'exercise_attempt_id'])->toArray()])->values(),
            'reviews' => $user->reviewSchedules()->orderBy('id')->get()
                ->map(fn ($r) => $r->makeHidden(['id', 'user_id'])->toArray())->values(),
            'reports' => $user->progressReports()->orderBy('period_start')->get()
                ->map(fn ($r) => $r->makeHidden(['id', 'user_id', 'ai_interaction_id'])->toArray())->values(),
            'ai_interactions' => AiInteraction::where('user_id', $user->id)->orderBy('id')->get()->map(fn ($i) => [
                'uuid' => $i->uuid, 'thread_uuid' => $i->thread_uuid, 'kind' => $i->kind, 'language' => $i->language,
                'user_message' => $i->user_message, 'response_text' => $i->response_text, 'status' => $i->status,
                'created_at' => $i->created_at?->toIso8601String(),
            ])->values(),
            'devices' => $user->devices()->get()->map(fn ($d) => [
                'label' => $d->label, 'last_seen_at' => $d->last_seen_at?->toIso8601String(), 'revoked_at' => $d->revoked_at?->toIso8601String(),
            ])->values(),
        ];
    }

    /** Attempts as flat rows (shared by JSON and CSV), streamed in chunks. */
    public function attemptRows(User $user): Generator
    {
        $query = ExerciseAttempt::with(['exercise.topic', 'session'])->where('user_id', $user->id)->orderBy('id');
        foreach ($query->lazy(500) as $a) {
            yield [
                'attempt_uuid' => $a->uuid,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'exercise_code' => $a->exercise?->code,
                'exercise_type' => $a->exercise?->type,
                'topic' => $a->exercise?->topic?->code,
                'mode' => $a->mode,
                'source' => $a->source,
                'is_correct' => $a->is_correct,
                'score' => (float) $a->score,
                'difficulty' => $a->difficulty,
                'hints_used' => $a->hints_used,
                'answer_revealed' => (bool) $a->answer_revealed,
                'response_ms' => $a->response_ms,
                'active_ms' => $a->active_ms,
                'mistake_tag' => $a->mistake_tag,
                'error_category' => $a->error_category,
                'error_source' => $a->error_source,
                'item_mode' => $a->item_mode,
                'notes_used' => (bool) $a->notes_used,
                'self_explanation' => $a->self_explanation,
                'session_uuid' => $a->session?->uuid,
                'response' => $a->response,
            ];
        }
    }

    /** CSV cell hardening: neutralises spreadsheet formula injection. */
    public static function csvCell(mixed $value): string
    {
        $value = match (true) {
            is_bool($value) => $value ? '1' : '0',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE),
            $value === null => '',
            default => (string) $value,
        };

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
