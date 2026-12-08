<?php

namespace App\Http\Controllers\Reports;

use App\Domain\Reporting\ProgressReportService;
use App\Http\Controllers\Controller;
use App\Models\ProgressReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private readonly ProgressReportService $reports) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('reports/Index', [
            'reports' => $user->progressReports()->orderByDesc('period_start')->get()
                ->map(fn (ProgressReport $r) => [
                    'uuid' => $r->uuid,
                    'period_start' => $r->period_start->toDateString(),
                    'period_end' => $r->period_end->toDateString(),
                    'attempts' => $r->data['attempts'] ?? 0,
                    'accuracy' => $r->data['accuracy'] ?? null,
                    'active_minutes' => $r->data['active_minutes'] ?? 0,
                    'has_narrative' => (bool) $r->narrative,
                ])->values(),
            'lastWeek' => $this->reports->lastCompletedWeek($user)->toDateString(),
            'currentWeek' => CarbonImmutable::now($user->timezone())->startOfWeek()->toDateString(),
        ]);
    }

    public function show(Request $request, string $uuid): Response
    {
        $report = $request->user()->progressReports()->where('uuid', $uuid)->firstOrFail();

        return Inertia::render('reports/Show', [
            'report' => [
                'uuid' => $report->uuid,
                'period_start' => $report->period_start->toDateString(),
                'period_end' => $report->period_end->toDateString(),
                'data' => $report->data,
                'narrative' => $report->narrative,
            ],
            'narrativeAvailable' => $this->reports->narrativeAvailable($request->user()),
        ]);
    }

    /** Generates (or refreshes) the report of a given week on demand: last week or the week in progress. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['week' => ['required', 'date_format:Y-m-d'], 'narrative' => ['sometimes', 'boolean']]);
        $user = $request->user();
        $week = CarbonImmutable::parse($data['week'], $user->timezone())->startOfWeek();
        abort_if($week->isAfter(CarbonImmutable::now($user->timezone())), 422, 'No se puede generar un informe de una semana futura.');

        $report = $this->reports->generateWeekly($user, $week, (bool) ($data['narrative'] ?? false));
        if (! $report) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'No hay actividad registrada en esa semana: no se genera informe.']);

            return back();
        }

        return to_route('reports.show', $report->uuid);
    }

    public function narrative(Request $request, string $uuid): RedirectResponse
    {
        $user = $request->user();
        $report = $user->progressReports()->where('uuid', $uuid)->firstOrFail();
        $this->reports->attachNarrative($user, $report);
        $report->refresh();
        Inertia::flash('toast', $report->narrative
            ? ['type' => 'success', 'message' => 'Resumen del tutor añadido.']
            : ['type' => 'error', 'message' => 'El tutor IA no pudo redactar el resumen ahora.']);

        return back();
    }
}
