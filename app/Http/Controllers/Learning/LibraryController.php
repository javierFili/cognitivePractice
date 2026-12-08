<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Assessment\AssessmentBuilder;
use App\Domain\Exercise\ExerciseType;
use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'domain' => ['nullable', 'string', 'max:40'],
            'skill' => ['nullable', 'string', 'max:60'],
            'type' => ['nullable', 'string', 'max:40'],
            'difficulty' => ['nullable', 'integer', 'between:1,5'],
            'status' => ['nullable', 'in:new,failed,solved'],
        ]);
        $user = $request->user();
        $stats = ExerciseAttempt::where('user_id', $user->id)->selectRaw('exercise_id, COUNT(*) as attempts, MAX(is_correct) as solved')
            ->groupBy('exercise_id')->get()->keyBy('exercise_id');

        $query = Exercise::published()->with(['skill:id,name,code,domain_id', 'topic:id,name', 'currentVersion:id,prompt,learning_objective'])
            ->whereNotIn('id', AssessmentBuilder::reservedExerciseIds())
            ->when($filters['domain'] ?? null, fn ($q, $v) => $q->whereHas('skill.domain', fn ($d) => $d->where('code', $v)))
            ->when($filters['skill'] ?? null, fn ($q, $v) => $q->whereHas('skill', fn ($s) => $s->where('code', $v)))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['difficulty'] ?? null, fn ($q, $v) => $q->where('difficulty', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->whereHas('currentVersion', fn ($c) => $c->where('prompt', 'like', '%'.addcslashes($v, '%_\\').'%')))
            ->when(($filters['status'] ?? null) === 'new', fn ($q) => $q->whereNotIn('id', $stats->keys()))
            ->when(($filters['status'] ?? null) === 'solved', fn ($q) => $q->whereIn('id', $stats->where('solved', 1)->keys()))
            ->when(($filters['status'] ?? null) === 'failed', fn ($q) => $q->whereIn('id', $stats->where('solved', 0)->keys()))
            ->orderBy('skill_id')->orderBy('difficulty')->orderBy('id');

        return Inertia::render('library/Index', [
            'exercises' => $query->paginate(20)->withQueryString()->through(fn (Exercise $e) => [
                'uuid' => $e->uuid, 'type' => $e->type, 'type_label' => ExerciseType::from($e->type)->label(), 'difficulty' => $e->difficulty,
                'estimated_seconds' => $e->estimated_seconds, 'skill' => $e->skill->name, 'topic' => $e->topic->name,
                'prompt' => Str::limit($e->currentVersion?->prompt ?? '', 160),
                'objective' => $e->currentVersion?->learning_objective, 'source' => $e->source,
                'attempts' => (int) ($stats[$e->id]->attempts ?? 0), 'solved' => isset($stats[$e->id]) ? (bool) $stats[$e->id]->solved : null,
            ]),
            'filters' => $filters,
            'domains' => Domain::with('skills:id,domain_id,code,name')->orderBy('sort')->get(['id', 'code', 'name'])
                ->map(fn ($d) => ['code' => $d->code, 'name' => $d->name, 'skills' => $d->skills->map->only(['code', 'name'])->values()]),
            'types' => collect(ExerciseType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->values(),
        ]);
    }
}
