<?php

/*
| Parameters of the adaptive engine (docs/ADAPTIVE_ENGINE_SPEC.md). Changing any value requires bumping
| `version` (stored with every state/decision/session). `v1` keeps the previous engine for `adaptive:replay`.
*/
return [
    'version' => 'adaptive-v2.1',

    // Evidence window: last N graded attempts, no older than `window_days`.
    'window' => 40,
    'window_days' => 60,
    'prior_weight' => 4.0,
    'credible_quantile' => 0.2, // L80 = 20 % quantile of the Beta posterior

    // Weights of I1 (precision).
    'hint_penalty' => 0.2,
    'hint_floor' => 0.4,
    'revealed_factor' => 0.5,
    'guided_factor' => 0.5,
    'recency_decay' => 0.95,
    'difficulty_weight_step' => 0.15,
    'difficulty_weight_bounds' => [0.6, 1.4],
    'repeat_weight' => 0.5,

    // Minimum evidence for each indicator to be valid.
    'min' => ['i1' => 6, 'i2_sessions' => 3, 'i3_at_level' => 4, 'i4' => 6, 'i5' => 6, 'i6' => 3, 'i7' => 3],
    'consistency' => ['sessions' => 4, 'session_accuracy' => 0.7],
    'complexity_accuracy' => 0.75,
    'retention_min_days' => 7,
    'transfer_after' => 3, // first attempts of a new family after the first N attempts of the skill

    'states' => ['developing' => 0.55, 'provisional' => 0.75, 'provisional_consistency' => 0.75, 'recover_below' => 0.5],

    // A2–A5.
    'step_down' => ['recent' => 6, 'max_accuracy' => 0.40, 'min_sessions' => 2],
    'targeted_error' => ['window' => 10, 'share' => 0.40, 'min_failures' => 4],
    'advance_difficulty' => ['l80' => 0.80, 'independent' => 8, 'consistency' => 0.75, 'autonomy' => 0.75, 'new_variant_correct' => 2, 'min_sessions' => 2],
    // A6 / §5 level gates (no calendar limit, decision D2).
    'level_gates' => ['l80' => 0.75, 'independent' => 12, 'sessions' => 3, 'consistency' => 0.75, 'autonomy' => 0.75, 'retention' => 0.70, 'transfer' => 0.67,
        // v2.1 (GENERAL_COGNITIVE_TRANSFER.md §5): T4 ≥ 0.5 when explanations are valid; first-attempt success in 2 other formats.
        'explanation' => 0.5, 'formats' => 2],
    'max_level' => 3,

    // v2.1 transfer profile T1–T5, rule A8 and transfer probes (GENERAL_COGNITIVE_TRANSFER.md).
    'transfer' => [
        'min' => ['t1' => 5, 't2' => 5, 't3' => 3, 't4' => 3, 't5' => 3],
        'known_after' => 5,       // a format practised ≥ 5 times counts as known (T1)
        'new_format_below' => 3,  // first attempts in a format practised < 3 times count as another context (T5)
        'vary_format_gap' => 0.30, // A8: T2 − T5 ≥ 0.30 → vary the format instead of raising the difficulty
        'explanation_weight' => 0.5, // open responses (rubric + self-assessment) weigh 0.5 in I1 (decision D25)
    ],
    'probes' => [
        'min_independent' => 6,   // attempts in one format before probing another
        'min_accuracy' => 0.70,
        'due_days' => [2, 5],
        'per_session' => 1,
        'expire_days' => 21,
    ],

    // Level 4 — Integración Cognitiva Avanzada (LEVEL_4_COGNITIVE_INTEGRATION.md §3, decision D23).
    'level4' => [
        'primary_level' => 3,
        'primary_l80' => 0.55,
        'secondary_level' => 2,
        'block_minutes' => 8,     // 30-minute sessions only
        'session_minutes' => 30,
        // Topic (phase 4) => primary skills (any of them opens the area) and secondary skills (all at level ≥ 2).
        'areas' => [
            'l4.complex_reasoning' => ['label' => 'Razonamiento complejo', 'primary' => ['logical_reasoning'], 'secondary' => ['abstract_reasoning', 'working_memory']],
            'l4.systems' => ['label' => 'Pensamiento sistémico', 'primary' => ['software_design'], 'secondary' => ['information_interpretation', 'problem_solving']],
            'l4.memory_processing' => ['label' => 'Memoria y procesamiento', 'primary' => ['working_memory'], 'secondary' => ['instruction_comprehension', 'arithmetic']],
            'l4.critical_analysis' => ['label' => 'Pensamiento crítico', 'primary' => ['critical_thinking'], 'secondary' => ['information_interpretation', 'probability']],
            'l4.quantitative' => ['label' => 'Razonamiento matemático', 'primary' => ['algebra', 'probability'], 'secondary' => ['information_interpretation', 'logical_reasoning']],
            'l4.spatial_planning' => ['label' => 'Espacial y visual', 'primary' => ['spatial_2d', 'spatial_3d'], 'secondary' => ['problem_solving', 'working_memory']],
            'l4.novel_problems' => ['label' => 'Problemas nuevos', 'primary' => ['problem_solving'], 'secondary' => []],
            'l4.interdisciplinary' => ['label' => 'Integración interdisciplinaria', 'primary' => ['interdisciplinary'], 'secondary' => []],
        ],
    ],

    // §4 memorization detection.
    'memorization' => ['min_group' => 5, 'gap' => 0.25, 'fast_ratio' => 0.30, 'fast_min' => 3, 'transfer_floor' => 0.40, 'high_precision' => 0.75, 'clear_after' => 4],

    // §3 behavioural error signals.
    'haste_ratio' => 0.25,
    'attention_ratio' => 0.40,

    // §7 priors (until the integrated calibration ends) and initial difficulty from Form A.
    'default_prior' => 0.30,
    'english_prior' => 0.25,
    'baseline_clamp' => [0.15, 0.60],
    'skill_priors' => [
        'code_reading' => 0.50, 'programming_fundamentals' => 0.50, 'debugging' => 0.50,
        'algorithmic_thinking' => 0.25, 'problem_solving_code' => 0.25,
        'arithmetic' => 0.30, 'fractions_ratios' => 0.30, 'algebra' => 0.20, 'probability' => 0.20,
    ],
    'initial_difficulty' => [
        'problem_solving' => 1, 'algorithmic_thinking' => 1, 'logical_reasoning' => 1, 'algebra' => 1, 'visual_memory' => 1, 'critical_thinking' => 1,
        'arithmetic' => 2, 'fractions_ratios' => 2, 'working_memory' => 2, 'spatial_2d' => 2, 'abstract_reasoning' => 2, 'verbal_reasoning' => 2,
        'attention' => 3, 'spatial_3d' => 3,
    ],
    'calibration' => ['days' => 14, 'min_independent' => 4, 'max_items' => 6, 'prior_weight' => 2],

    'difficulty_mix' => ['at' => 0.7, 'below' => 0.2, 'above' => 0.1],
    'recent_exclusion_days' => 7,

    // §6 reviews.
    'review' => ['pass_quality' => 0.6, 'min_ease' => 1.3, 'max_ease' => 2.8, 'initial_ease' => 2.3, 'hinted_quality_cap' => 0.6, 'max_per_session' => 3],
    'verification_days' => [7, 21, 45],

    // Help ladder (AI_TUTOR_PERSONALIZATION.md §2 and §6).
    'tutor_unlock_seconds' => 60,
    'help_index_threshold' => 0.35,

    'v1' => [
        'version' => 'adaptive-v1',
        'window' => 30,
        'prior_weight' => 4.0,
        'default_prior' => 0.30,
        'english_prior' => 0.25,
        'hint_penalty' => 0.2,
        'hint_floor' => 0.4,
        'revealed_factor' => 0.5,
        'recency_decay' => 0.93,
        'difficulty_weight_step' => 0.15,
        'difficulty_weight_bounds' => [0.6, 1.4],
        'transfer_first_weight' => 1.2,
        'transfer_repeat_weight' => 0.7,
        'bands' => ['reinforce' => 0.0, 'vary' => 0.50, 'consolidate' => 0.70, 'advance' => 0.85],
        'advance' => ['min_at_level' => 8, 'min_sessions' => 2, 'max_hint_rate' => 0.25, 'min_transfer' => 2, 'min_mastery' => 0.85],
        'step_down' => ['recent' => 6, 'max_accuracy' => 0.40, 'min_sessions' => 2],
        'min_evidence_for_change' => 6,
    ],
];
