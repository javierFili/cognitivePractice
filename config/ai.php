<?php

/*
| AI module (AI_INTEGRATION.md). The AI is an optional assistant: every core feature works without it.
| API keys live only in .env and are never sent to the browser.
*/
return [
    'enabled' => (bool) env('AI_ENABLED', false),

    // anthropic | openai | deepseek | null
    'provider' => env('AI_PROVIDER', 'null'),

    'timeout_seconds' => (int) env('AI_TIMEOUT', 45),

    'providers' => [
        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
            // Thinking is always on for Opus 5.5; effort controls depth/cost. Tutoring needs little depth.
            'effort' => env('ANTHROPIC_EFFORT', 'low'),
            // Server-side refusal fallbacks (beta). On a policy decline the API retries on a recommended model.
            'fallbacks' => (bool) env('ANTHROPIC_FALLBACKS', true),
            'fallbacks_beta' => 'server-side-fallback-2026-07-01',
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'deepseek' => [
            'api_key' => env('DEEPSEEK_API_KEY'),
            'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com'),
            'model' => env('DEEPSEEK_MODEL', 'deepseek-chat'),
        ],
    ],

    /*
    | USD per million tokens [input, output]. Used only to estimate cost in ai_usage_logs.
    | Verify against each provider's current price list; unknown models are logged with cost 0
    | and flagged as price_unknown.
    */
    'prices' => [
        'claude-opus-5-5' => [4.00, 20.00],
        'claude-sonnet-5-5' => [2.00, 10.00],
        'claude-haiku-5-5' => [0.10, 0.50],
        'gpt-4o-mini' => [0.15, 0.60],
        'deepseek-chat' => [0.27, 1.10],
    ],

    'limits' => [
        'requests_per_day' => (int) env('AI_USER_DAILY_REQUESTS', 60),
        'user_monthly_usd' => (float) env('AI_USER_MONTHLY_USD', 5),
        'global_monthly_usd' => (float) env('AI_GLOBAL_MONTHLY_USD', 20),
        'chat_history_turns' => 8,
        'message_max_chars' => 2000,
    ],

    // Output token caps per kind (keeps answers short and costs bounded).
    'max_tokens' => [
        'hint' => 1200,
        'explain' => 2000,
        'chat' => 2500,
        'error_analysis' => 3000,
        'generate' => 8000,
        'report' => 2500,
        'reasoning' => 1200,
        'methods' => 2500,
        'from_error' => 8000,
        'recommend' => 1500,
    ],
];
