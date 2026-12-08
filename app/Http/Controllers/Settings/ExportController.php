<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Export\UserDataExporter;
use App\Domain\Platform\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly UserDataExporter $exporter, private readonly AuditLogger $audit) {}

    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Export', [
            'counts' => [
                'attempts' => $user->attempts()->count(),
                'sessions' => $user->dailySessions()->count(),
                'reports' => $user->progressReports()->count(),
                'ai_interactions' => $user->aiInteractions()->count(),
            ],
        ]);
    }

    public function json(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->audit($request, 'json');

        return response()->json($this->exporter->toArray($user), 200, [
            'Content-Disposition' => 'attachment; filename="cognitive-x-'.now()->format('Ymd-His').'.json"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function csv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $this->audit($request, 'csv');

        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so spreadsheet apps detect the encoding
            fputcsv($out, UserDataExporter::CSV_COLUMNS, escape: '');
            foreach ($this->exporter->attemptRows($user) as $row) {
                fputcsv($out, array_map(UserDataExporter::csvCell(...), array_values($row)), escape: '');
            }
            fclose($out);
        }, 'cognitive-x-intentos-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function audit(Request $request, string $format): void
    {
        $this->audit->log($request->user(), 'data.exported', $request->user(), ['format' => $format]);
    }
}
