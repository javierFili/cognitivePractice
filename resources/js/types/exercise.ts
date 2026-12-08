export type ExerciseType =
    | 'single_choice'
    | 'multiple_choice'
    | 'true_false'
    | 'numeric'
    | 'text_answer'
    | 'sequence_completion'
    | 'matching'
    | 'ordering'
    | 'logic_grid'
    | 'memory_recall'
    | 'reverse_sequence'
    | 'pattern_recognition'
    | 'code_tracing'
    | 'pseudocode'
    | 'algorithm_design'
    | 'debugging'
    | 'short_programming'
    | 'reading_comprehension'
    | 'grammar'
    | 'vocabulary'
    | 'case_study'
    | 'simulation'
    | 'diagram'
    | 'schedule_plan'
    | 'open_response';

export type LabeledItem = { id: string; label: string };
export type Option = { key: string; label: string };

/** Public payload of an exercise: never contains answers. */
export type PublicExercise = {
    exercise_uuid: string;
    version: number;
    type: ExerciseType;
    type_label: string;
    difficulty: number;
    estimated_seconds: number;
    instructions: string | null;
    prompt: string;
    learning_objective: string | null;
    payload: Record<string, any>;
    options: Option[];
    hint_count: number;
    topic: string | null;
    skill: string | null;
};

export type ExerciseResponse = Record<string, any>;

export type Feedback = {
    is_correct: boolean | null;
    score: number;
    status: 'graded' | 'needs_review';
    details: Record<string, any>;
    mistake_tag: string | null;
    option_feedback: string | null;
    correct_response: ExerciseResponse;
    correct_options: string[];
    explanation: string | null;
    solution_steps: string[];
    common_mistakes: string[];
    options_feedback: {
        key: string;
        correct: boolean;
        feedback: string | null;
    }[];
    hints_used?: number;
    answer_revealed?: boolean;
    attempt_uuid?: string;
    error_category?: string | null;
    error_category_label?: string | null;
    self_explanation?: string | null;
};

export type Lesson = {
    id: number;
    topic: string | null;
    title: string;
    summary: string;
    body: string;
    method: { name: string; steps: string[] } | null;
    worked_example: {
        problem: string;
        steps: string[];
        answer?: string;
    } | null;
    key_ideas: string[] | null;
    common_pitfalls: string[];
};

/** Help ladder state (server-computed): hints/tutor unlock after a written plan or 60 s; never in no-help mode. */
export type HelpState = {
    blocked: boolean;
    unlocked: boolean;
    unlock_in: number;
    plan_written: boolean;
    no_help: boolean;
};

export type SessionItemView = {
    item_id: number;
    position: number;
    block: string;
    reason: string;
    status: string;
    exercise: PublicExercise;
    hints: string[];
    item_mode?: 'guided' | 'independent';
    ask_explanation?: boolean;
    lesson?: Lesson | null;
    help?: HelpState;
};
