<?php

namespace App\Http\Controllers\Admin;

use App\Domain\AI\ContentGenerationService;
use App\Domain\Exercise\ExerciseType;
use App\Domain\Platform\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AiGeneratedContent;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AiContentController extends Controller
{
    public function __construct(private readonly ContentGenerationService $generator, private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        Gate::authorize('review-ai-content');
        $status = $request->query('status', 'needs_review');

        return Inertia::render('admin/AiContent', [
            'status' => $status,
            'items' => AiGeneratedContent::with('topic:id,name,code')->when($status !== 'all', fn ($q) => $q->where('validation_status', $status))
                ->latest('id')->paginate(10)->withQueryString()->through(fn (AiGeneratedContent $c) => [
                    'uuid' => $c->uuid, 'status' => $c->validation_status, 'topic' => $c->topic?->name, 'payload' => $c->payload,
                    'report' => $c->validation_report, 'review_note' => $c->review_note, 'created_at' => $c->created_at?->toIso8601String(),
                ]),
            'topics' => Topic::with('skill:id,name')->orderBy('code')->get(['id', 'code', 'name', 'skill_id', 'phase'])
                ->map(fn ($t) => ['code' => $t->code, 'name' => $t->name, 'skill' => $t->skill->name]),
            'types' => collect(ExerciseType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()]),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        Gate::authorize('manage-content');
        $data = $request->validate([
            'topic' => ['required', 'exists:topics,code'],
            'type' => ['required', Rule::enum(ExerciseType::class)],
            'difficulty' => ['required', 'integer', 'between:1,5'],
            'count' => ['required', 'integer', 'between:1,5'],
        ]);
        $items = $this->generator->generate($request->user(), Topic::where('code', $data['topic'])->firstOrFail(), $data['type'], (int) $data['difficulty'], (int) $data['count']);
        $ok = collect($items)->where('validation_status', 'needs_review')->count();
        $this->audit->log($request->user(), 'ai_content.generated', null, ['topic' => $data['topic'], 'type' => $data['type'], 'count' => count($items), 'valid' => $ok]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Generados '.count($items).", {$ok} pasan la validación automática y esperan revisión."]);

        return back();
    }

    public function approve(Request $request, string $uuid): RedirectResponse
    {
        Gate::authorize('review-ai-content');
        $content = AiGeneratedContent::where('uuid', $uuid)->firstOrFail();
        $exercise = $this->generator->approve($request->user(), $content, $request->string('note')->limit(500)->value() ?: null);
        $this->audit->log($request->user(), 'ai_content.approved', $exercise, ['content' => $uuid]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ejercicio publicado en el banco.']);

        return back();
    }

    public function reject(Request $request, string $uuid): RedirectResponse
    {
        Gate::authorize('review-ai-content');
        $content = AiGeneratedContent::where('uuid', $uuid)->firstOrFail();
        $this->generator->reject($request->user(), $content, $request->string('note')->limit(500)->value() ?: null);
        $this->audit->log($request->user(), 'ai_content.rejected', null, ['content' => $uuid]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contenido rechazado.']);

        return back();
    }
}
