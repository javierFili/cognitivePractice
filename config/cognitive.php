<?php

return [
    /*
    | Registration mode: "invite" (default, requires a valid invitation token),
    | "open" (public sign-up, must be enabled explicitly) or "closed".
    */
    'registration_mode' => env('REGISTRATION_MODE', 'invite'),

    'invitation_ttl_days' => (int) env('INVITATION_TTL_DAYS', 7),

    'default_timezone' => env('DEFAULT_USER_TIMEZONE', 'Europe/Rome'),

    'owner_email' => env('OWNER_EMAIL'),

    'session_lengths' => [5, 10, 15, 30],

    'program' => [
        'length_days' => 90,
        'phases' => [
            1 => ['name' => 'Fundamentos', 'from' => 1, 'to' => 30, 'goal' => 'Desarrollar procedimientos ordenados para resolver problemas.'],
            2 => ['name' => 'Razonamiento', 'from' => 31, 'to' => 60, 'goal' => 'Resolver problemas de varias etapas.'],
            3 => ['name' => 'Aplicación', 'from' => 61, 'to' => 90, 'goal' => 'Resolver problemas nuevos con autonomía.'],
        ],
        // Days that carry a formal assessment instead of (part of) the normal session.
        'milestone_assessments' => [30 => 'day30', 60 => 'day60', 90 => 'day90'],
    ],

    /*
    | Session modules (decision D4, PERSONALIZED_LEARNING_PLAN.md): M1 recall 5 + M2 focus 15 + M3 complement 7
    | + reflection 3. M2 rotates by weekday; M3 adds a complement. Short sessions keep M1 and part of M2.
    */
    'modules' => ['recall' => 5, 'focus' => 15, 'complement' => 7, 'reflection' => 3],
    // With an open Level 4 area (v1.2): M2 and M3 give 8 minutes to the integration block.
    'modules_with_level4' => ['recall' => 5, 'focus' => 10, 'integration' => 8, 'complement' => 4, 'reflection' => 3],

    'short_sessions' => [
        5 => ['recall' => 5],
        10 => ['recall' => 4, 'focus' => 6],
        15 => ['recall' => 5, 'focus' => 10],
    ],

    // ISO weekday => skill group of M2. "weakest_*" groups pick the weakest skill of the group.
    'focus_rotation' => [1 => 'logic', 2 => 'math', 3 => 'solving', 4 => 'weakest_core', 5 => 'critical', 6 => 'integrative', 7 => 'weakest_core'],
    // ISO weekday => skill group of M3. Saturday's M3 hosts the weekly check when it is pending.
    'complement_rotation' => [1 => 'wm_strategy', 2 => 'critical_verbal', 3 => 'english', 4 => 'attention_visual', 5 => 'transfer', 6 => 'abstract', 7 => 'abstract'],
    'weekly_check_weekday' => 6,

    'skill_groups' => [
        'logic' => ['label' => 'Lógica', 'skills' => ['logical_reasoning']],
        'math' => ['label' => 'Matemáticas', 'skills' => ['arithmetic', 'fractions_ratios', 'algebra', 'probability']],
        'solving' => ['label' => 'Resolución de problemas y algoritmos', 'skills' => ['problem_solving', 'algorithmic_thinking', 'instruction_comprehension']],
        'weakest_core' => ['label' => 'Lógica o matemáticas (la más débil)', 'skills' => ['logical_reasoning', 'arithmetic', 'fractions_ratios', 'algebra', 'probability']],
        'critical' => ['label' => 'Pensamiento crítico', 'skills' => ['critical_thinking', 'information_interpretation']],
        'integrative' => ['label' => 'Repaso integrador', 'skills' => ['logical_reasoning', 'algebra', 'fractions_ratios', 'problem_solving', 'critical_thinking'], 'mixed' => true],
        'wm_strategy' => ['label' => 'Memoria de trabajo con estrategia', 'skills' => ['working_memory'], 'mixed' => true],
        'critical_verbal' => ['label' => 'Razonamiento verbal e instrucciones', 'skills' => ['verbal_reasoning', 'instruction_comprehension', 'critical_thinking'], 'mixed' => true],
        'english' => ['label' => 'Inglés: lectura técnica', 'skills' => ['reading', 'vocabulary', 'grammar'], 'mixed' => true],
        'attention_visual' => ['label' => 'Atención, memoria visual y espacial', 'skills' => ['attention', 'visual_memory', 'spatial_2d', 'spatial_3d'], 'mixed' => true],
        'transfer' => ['label' => 'Transferencia y aplicación', 'skills' => ['interdisciplinary', 'software_design', 'information_interpretation', 'code_reading', 'programming_fundamentals', 'debugging', 'problem_solving_code', 'java_backend'], 'mixed' => true],
        'abstract' => ['label' => 'Razonamiento abstracto y espacial', 'skills' => ['abstract_reasoning', 'spatial_2d', 'processing_speed'], 'mixed' => true],
    ],

    'module_labels' => [
        'recall' => 'M1 · Recuperar',
        'focus' => 'M2 · Foco',
        'complement' => 'M3 · Complemento',
        'integration' => 'Nivel 4 · Integración',
        'reflection' => 'Reflexión',
        'library' => 'Biblioteca',
        'practice_error' => 'Practicar este error',
    ],

    /*
    | Cognitive Evaluation (docs/COGNITIVE_TEST_INTEGRATION.md): the original test, run inside the platform.
    | Results are internal performance indicators on the test's tasks: never IQ, percentiles or diagnoses.
    */
    'evaluation' => [
        // Server-side verification runs the same engine with Node (decision D18). Only the binary is needed.
        'node_binary' => env('NODE_BINARY', 'node'),
        'verify_timeout' => 60,
        // Policy (decision D20): Form B at day 90 of training, then ≥ 90 days between evaluations.
        'form_b_day' => 90,
        'min_days_between' => 90,
        // Interpretable change per module / global index (the test's own standard error).
        'module_threshold' => 25,
        'global_threshold' => 10,
        // Test module id => platform baseline key (skills.baseline_key).
        'modules' => [
            'logical' => 'logical_reasoning', 'abstract' => 'abstract_reasoning', 'mathematical' => 'mathematics',
            'verbal' => 'verbal_reasoning', 'spatial2d' => 'spatial_2d', 'spatial3d' => 'spatial_3d',
            'workingMemory' => 'working_memory', 'visualMemory' => 'visual_memory', 'attention' => 'attention',
            'processing' => 'processing_speed', 'critical' => 'critical_thinking', 'computational' => 'computational_thinking',
            'creativity' => null,
        ],
        // Focus suggestions (docs/GENERAL_COGNITIVE_TRANSFER.md §4.1): related training skills per test module. They only
        // raise the presence of these skills in M3 for a while; mastery, difficulty and levels are never touched.
        'focus_map' => [
            'logical' => ['logical_reasoning', 'problem_solving'],
            'abstract' => ['abstract_reasoning'],
            'mathematical' => ['arithmetic', 'fractions_ratios', 'algebra', 'probability'],
            'verbal' => ['verbal_reasoning', 'instruction_comprehension'],
            'spatial2d' => ['spatial_2d'],
            'spatial3d' => ['spatial_3d'],
            'workingMemory' => ['working_memory'],
            'visualMemory' => ['visual_memory'],
            'attention' => ['attention', 'instruction_comprehension'],
            'processing' => [],
            'critical' => ['critical_thinking', 'information_interpretation'],
            'computational' => ['algorithmic_thinking', 'problem_solving', 'code_reading'],
        ],
        'focus' => ['weak_below' => 45, 'max_modules' => 3, 'boost' => 0.15, 'days' => 28],
    ],
];
