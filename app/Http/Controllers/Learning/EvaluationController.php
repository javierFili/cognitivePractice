<?php

namespace App\Http\Controllers\Learning;

use App\Domain\Assessment\BaselineService;
use App\Domain\Evaluation\EngineManifest;
use App\Domain\Evaluation\EvaluationComparisonService;
use App\Domain\Evaluation\EvaluationImportService;
use App\Domain\Evaluation\EvaluationScoringVerifier;
use App\Domain\Evaluation\EvaluationService;
use App\Http\Controllers\Controller;
use App\Models\AssessmentAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Cognitive Evaluation module (docs/COGNITIVE_TEST_INTEGRATION.md). */
class EvaluationController extends Controller
{
    public function __construct(
        private readonly EvaluationService $evaluations,
        private readonly EvaluationComparisonService $comparison,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $history = $this->evaluations->history($user);
        $active = $this->evaluations->active($user);
        $comparison = $history->count() >= 2 ? $this->comparison->compare($history[$history->count() - 2], $history->last()) : null;

        return Inertia::render('evaluation/Index', [
            'policy' => $this->evaluations->policy($user),
            'active' => $active ? $this->summary($active) + ['saved_at' => $active->state_saved_at?->toIso8601String(),
                'progress' => $this->progress($active)] : null,
            'history' => $history->reverse()->values()->map(fn (AssessmentAttempt $a) => $this->summary($a)),
            'series' => $this->series($history),
            'comparison' => $comparison,
            'modules' => collect(config('cognitive.evaluation.modules'))->keys()->map(fn ($id) => ['id' => $id, 'label' => EvaluationService::moduleLabel($id)])->values(),
            'engineVersion' => EngineManifest::version(),
            'verifierAvailable' => app(EvaluationScoringVerifier::class)->available(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modules' => ['nullable', 'array', 'min:1'],
            'modules.*' => ['string', 'in:'.implode(',', array_keys(config('cognitive.evaluation.modules')))],
            'acknowledge' => ['accepted'],
            'acknowledge_early' => ['nullable', 'boolean'],
            'device' => ['nullable', 'in:desktop,laptop,tablet,mobile'],
        ]);
        $user = $request->user();
        $policy = $this->evaluations->policy($user);
        if ($policy['early'] && ! ($data['acknowledge_early'] ?? false) && ! $this->evaluations->active($user)) {
            return back()->withErrors(['acknowledge_early' => $policy['early_reason'].' Confirma que quieres hacerla igualmente.']);
        }
        $attempt = $this->evaluations->start($user, $data['modules'] ?? null, array_filter(['device' => $data['device'] ?? null]));

        return to_route('evaluation.run', $attempt->uuid);
    }

    public function run(Request $request, string $uuid): Response|RedirectResponse
    {
        $attempt = $this->owned($request, $uuid);
        if ($attempt->status !== 'in_progress') {
            return to_route('evaluation.show', $attempt->uuid);
        }
        $snapshot = EvaluationService::snapshot($attempt);

        return Inertia::render('evaluation/Run', [
            'attempt' => $this->summary($attempt) + [
                'seed' => $attempt->seed,
                'modules' => $attempt->conditions['modules'] ?? array_keys(config('cognitive.evaluation.modules')),
                'exposure' => $attempt->conditions['exposure'] ?? 0,
            ],
            'snapshot' => $snapshot,
            'engineVersion' => EngineManifest::version(),
        ]);
    }

    public function state(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'seq' => ['required', 'integer', 'min:1'],
            'session' => ['required', 'array'],
            'conditions' => ['nullable', 'array'],
        ]);
        $this->guardSize($request);
        $result = $this->evaluations->saveState($request->user(), $this->owned($request, $uuid), $data['seq'], $data['session'], $data['conditions'] ?? []);

        return response()->json($result);
    }

    public function finish(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'session' => ['required', 'array'],
            'conditions' => ['nullable', 'array'],
        ]);
        $this->guardSize($request);
        $attempt = $this->evaluations->finish($request->user(), $this->owned($request, $uuid), $data['session'], $data['conditions'] ?? []);

        return response()->json(['status' => $attempt->status, 'scoring_status' => $attempt->scoring_status,
            'redirect' => route('evaluation.show', $attempt->uuid)]);
    }

    public function abandon(Request $request, string $uuid): RedirectResponse
    {
        $this->evaluations->abandon($this->owned($request, $uuid));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Evaluación descartada.']);

        return to_route('evaluation.index');
    }

    public function show(Request $request, string $uuid): Response|RedirectResponse
    {
        $attempt = $this->owned($request, $uuid);
        if ($attempt->status === 'in_progress') {
            return to_route('evaluation.run', $attempt->uuid);
        }
        $history = $this->evaluations->history($request->user());
        $index = $history->search(fn ($a) => $a->id === $attempt->id);
        $previous = $index !== false && $index > 0 ? $history[$index - 1] : null;
        $attempt->load('results.section');

        return Inertia::render('evaluation/Show', [
            'attempt' => $this->summary($attempt) + [
                'conditions' => collect($attempt->conditions ?? [])->except(['analysis', 'modules', 'mismatches'])->all(),
                'mismatches' => $attempt->conditions['mismatches'] ?? [],
                'analysis' => $attempt->conditions['analysis'] ?? null,
                'reviewable' => in_array($attempt->source, ['platform', 'imported_json'], true) && $attempt->status === 'completed',
            ],
            'results' => $attempt->results->sortBy(fn ($r) => $r->section?->position ?? 99)->values()->map(fn ($r) => [
                'module' => $r->details['module_id'] ?? null,
                'label' => $r->section?->title ?? (isset($r->details['baseline_key']) ? BaselineService::MODULES[$r->details['baseline_key']] ?? $r->details['baseline_key'] : '—'),
                'score' => $r->normalized === null ? null : (float) $r->normalized,
                'details' => $r->details,
            ]),
            'comparison' => $previous ? $this->comparison->compare($previous, $attempt) : null,
        ]);
    }

    public function review(Request $request, string $uuid): Response
    {
        $attempt = $this->owned($request, $uuid);
        abort_unless($attempt->status === 'completed' && in_array($attempt->source, ['platform', 'imported_json'], true), 404);
        $snapshot = EvaluationService::snapshot($attempt);
        abort_unless($snapshot !== null, 404);

        return Inertia::render('evaluation/Review', [
            'attempt' => $this->summary($attempt),
            'session' => $snapshot['session'],
        ]);
    }

    public function compare(Request $request): Response
    {
        $data = $request->validate(['a' => ['required', 'uuid'], 'b' => ['required', 'uuid', 'different:a']]);
        $a = $this->owned($request, $data['a']);
        $b = $this->owned($request, $data['b']);
        [$before, $after] = ($a->completed_at <=> $b->completed_at) <= 0 ? [$a, $b] : [$b, $a];

        return Inertia::render('evaluation/Compare', [
            'comparison' => $this->comparison->compare($before, $after),
            'options' => $this->evaluations->history($request->user())->reverse()->values()->map(fn ($x) => $this->summary($x)),
        ]);
    }

    public function import(Request $request, EvaluationImportService $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:20480', 'mimetypes:application/json,text/plain']]);
        $data = json_decode((string) file_get_contents($request->file('file')->getRealPath()), true);
        $result = is_array($data) ? $importer->import($request->user(), $data) : ['added' => 0, 'skipped' => 0, 'errors' => ['El archivo no contiene JSON válido.']];
        $message = "Importadas: {$result['added']} · ya existentes: {$result['skipped']}".($result['errors'] ? ' · con errores: '.count($result['errors']) : '');
        Inertia::flash('toast', ['type' => $result['added'] || ! $result['errors'] ? 'success' : 'error', 'message' => $message]);

        Inertia::flash('importErrors', array_slice($result['errors'], 0, 20));

        return back();
    }

    private function owned(Request $request, string $uuid): AssessmentAttempt
    {
        return $request->user()->assessmentAttempts()->where('uuid', $uuid)
            ->whereHas('assessment', fn ($q) => $q->whereIn('kind', [EvaluationService::KIND, 'external_baseline', 'external_followup']))
            ->with('assessment')->firstOrFail();
    }

    private function guardSize(Request $request): void
    {
        abort_if(strlen((string) $request->getContent()) > 3_000_000, 413, 'Estado de evaluación demasiado grande.');
    }

    private function summary(AssessmentAttempt $a): array
    {
        $kind = $a->assessment?->kind;

        return [
            'uuid' => $a->uuid,
            'form' => EvaluationService::formOf($a),
            'status' => $a->status,
            'source' => $kind === EvaluationService::KIND ? $a->source : 'legacy_'.$kind,
            'scoring_status' => $a->scoring_status ?? ($kind === EvaluationService::KIND ? null : 'imported'),
            'engine_version' => $a->engine_version,
            'started_at' => $a->started_at?->toIso8601String(),
            'completed_at' => $a->completed_at?->toIso8601String(),
            'date' => ($a->completed_at ?? $a->started_at)?->toDateString(),
            'global_index' => $a->global_index ?? (isset($a->conditions['global_index']) ? (float) $a->conditions['global_index'] : null),
            'global_index_se' => $a->global_index_se,
            'exposure' => $a->conditions['exposure'] ?? null,
        ];
    }

    private function progress(AssessmentAttempt $a): array
    {
        $session = EvaluationService::snapshot($a)['session'] ?? null;
        $ids = $session['moduleIds'] ?? ($a->conditions['modules'] ?? []);
        $closed = collect($ids)->filter(fn ($id) => ($session['modules'][$id]['status'] ?? null) === 'closed')->count();

        return ['closed' => $closed, 'total' => count($ids)];
    }

    /** Score per module over time (only platform and imported evaluations carry module ids). */
    private function series($history): array
    {
        $out = [];
        foreach ($history as $a) {
            $scores = $this->comparison->scores($a);
            $out[] = ['date' => ($a->completed_at ?? $a->started_at)?->toDateString(), 'form' => EvaluationService::formOf($a),
                'global' => $a->global_index ?? ($a->conditions['global_index'] ?? null),
                'modules' => $scores->map(fn ($s) => $s['score'])->all()];
        }

        return $out;
    }
}
