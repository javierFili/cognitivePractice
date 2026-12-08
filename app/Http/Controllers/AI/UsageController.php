<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UsageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $monthStart = CarbonImmutable::now($user->timezone())->startOfMonth()->utc();
        $summary = fn ($query) => [
            'requests' => (clone $query)->count(),
            'input_tokens' => (int) (clone $query)->sum('input_tokens'),
            'output_tokens' => (int) (clone $query)->sum('output_tokens'),
            'cost_usd' => round((float) (clone $query)->sum('cost_usd'), 4),
            'errors' => (clone $query)->whereNotIn('status', ['ok'])->count(),
            'by_kind' => (clone $query)->selectRaw('kind, COUNT(*) as requests, SUM(cost_usd) as cost')->groupBy('kind')->get()
                ->map(fn ($r) => ['kind' => $r->kind, 'requests' => (int) $r->requests, 'cost' => round((float) $r->cost, 4)]),
        ];
        $mine = AiUsageLog::where('user_id', $user->id)->where('created_at', '>=', $monthStart);

        return Inertia::render('settings/AiUsage', [
            'mine' => $summary($mine),
            'limits' => config('ai.limits'),
            'provider' => ['name' => config('ai.provider'), 'enabled' => (bool) config('ai.enabled')],
            'global' => Gate::allows('view-global-ai-usage') ? $summary(AiUsageLog::where('created_at', '>=', CarbonImmutable::now()->startOfMonth())) : null,
            'recent' => AiUsageLog::where('user_id', $user->id)->latest('id')->limit(20)->get(['kind', 'provider', 'model', 'input_tokens', 'output_tokens', 'cost_usd', 'latency_ms', 'status', 'error_code', 'created_at']),
        ]);
    }
}
