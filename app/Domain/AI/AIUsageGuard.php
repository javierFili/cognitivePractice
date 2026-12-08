<?php

namespace App\Domain\AI;

use App\Domain\AI\Contracts\AIProviderInterface;
use App\Domain\AI\Data\AIResponse;
use App\Domain\AI\Exceptions\AIException;
use App\Models\AiUsageLog;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Pre-flight checks (enabled, configured, daily count, monthly budgets) and cost accounting. */
class AIUsageGuard
{
    public function __construct(private readonly AIProviderInterface $provider) {}

    public function assertCanUse(User $user): void
    {
        if (! config('ai.enabled') || ! $this->provider->isConfigured()) {
            throw AIException::notConfigured();
        }
        if (! $user->settingsOrDefault()->ai_enabled) {
            throw AIException::disabled();
        }

        $tz = $user->timezone();
        $todayStart = CarbonImmutable::now($tz)->startOfDay()->utc();
        $monthStart = CarbonImmutable::now($tz)->startOfMonth()->utc();
        $limits = config('ai.limits');

        $today = AiUsageLog::where('user_id', $user->id)->where('created_at', '>=', $todayStart)->whereIn('status', ['ok', 'refused', 'blocked'])->count();
        if ($today >= $limits['requests_per_day']) {
            throw AIException::limit("Has alcanzado el límite diario de {$limits['requests_per_day']} consultas a la IA. Vuelve mañana.");
        }
        if (AiUsageLog::where('user_id', $user->id)->where('created_at', '>=', $monthStart)->sum('cost_usd') >= $limits['user_monthly_usd']) {
            throw AIException::limit('Has alcanzado tu presupuesto mensual de IA.');
        }
        if (AiUsageLog::where('created_at', '>=', CarbonImmutable::now()->startOfMonth())->sum('cost_usd') >= $limits['global_monthly_usd']) {
            throw AIException::limit('Se alcanzó el presupuesto mensual de IA de esta instancia.');
        }
    }

    /** @return array{cost: float, price_known: bool} */
    public static function cost(string $model, int $input, int $output): array
    {
        $prices = config('ai.prices');
        $price = $prices[$model] ?? null;
        if (! $price) {
            // Dated snapshots (e.g. "model-2026-01-01") match their base entry.
            foreach ($prices as $name => $p) {
                if (str_starts_with($model, $name)) {
                    $price = $p;
                    break;
                }
            }
        }

        return $price
            ? ['cost' => round(($input * $price[0] + $output * $price[1]) / 1_000_000, 6), 'price_known' => true]
            : ['cost' => 0.0, 'price_known' => false];
    }

    public function log(?User $user, ?int $interactionId, string $kind, ?AIResponse $response, string $status, ?string $errorCode = null): AiUsageLog
    {
        $model = $response?->model ?? $this->provider->model();
        $cost = $response ? self::cost($model, $response->inputTokens, $response->outputTokens) : ['cost' => 0.0, 'price_known' => true];

        return AiUsageLog::create([
            'user_id' => $user?->id,
            'ai_interaction_id' => $interactionId,
            'provider' => $response?->provider ?? $this->provider->name(),
            'model' => mb_substr($model, 0, 80),
            'kind' => $kind,
            'input_tokens' => $response?->inputTokens ?? 0,
            'output_tokens' => $response?->outputTokens ?? 0,
            'cost_usd' => $cost['cost'],
            'latency_ms' => $response?->latencyMs ?? 0,
            'status' => $status,
            'error_code' => $errorCode ?? ($cost['price_known'] ? null : 'price_unknown'),
            'created_at' => now(),
        ]);
    }
}
