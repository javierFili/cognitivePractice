<?php

namespace App\Http\Controllers\Learning;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\NotebookEntry;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Optional personal notebook (decision D13). Entries are private: foreign entries are a 404. */
class NotebookController extends Controller
{
    public function index(Request $request): Response
    {
        $entries = $request->user()->notebookEntries()->with(['topic:id,name', 'exercise:id,code'])->latest('updated_at')->paginate(30);

        return Inertia::render('notebook/Index', [
            'entries' => $entries->through(fn (NotebookEntry $e) => $this->present($e)),
            'topics' => Topic::orderBy('name')->get(['code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $entry = $request->user()->notebookEntries()->create($data);
        if ($request->wantsJson()) {
            return response()->json($this->present($entry->load('topic:id,name')), 201);
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota guardada.']);

        return back();
    }

    public function update(Request $request, string $uuid): RedirectResponse
    {
        $this->owned($request, $uuid)->update($this->validated($request));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota actualizada.']);

        return back();
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $this->owned($request, $uuid)->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota eliminada.']);

        return back();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:10000'],
            'topic' => ['nullable', 'string', 'exists:topics,code'],
            'exercise' => ['nullable', 'uuid'],
        ]);

        return [
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            'topic_id' => isset($data['topic']) ? Topic::where('code', $data['topic'])->value('id') : null,
            'exercise_id' => isset($data['exercise']) ? Exercise::where('uuid', $data['exercise'])->value('id') : null,
        ];
    }

    private function owned(Request $request, string $uuid): NotebookEntry
    {
        return $request->user()->notebookEntries()->where('uuid', $uuid)->firstOrFail();
    }

    private function present(NotebookEntry $e): array
    {
        return ['uuid' => $e->uuid, 'title' => $e->title, 'body' => $e->body, 'topic' => $e->topic?->name,
            'updated_at' => $e->updated_at?->toIso8601String()];
    }
}
