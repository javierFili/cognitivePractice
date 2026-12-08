import type { Component } from 'vue';
import CaseStudyExercise from './CaseStudyExercise.vue';
import ChoiceExercise from './ChoiceExercise.vue';
import ClozeExercise from './ClozeExercise.vue';
import CodeTracingExercise from './CodeTracingExercise.vue';
import DebuggingExercise from './DebuggingExercise.vue';
import DiagramExercise from './DiagramExercise.vue';
import LogicGridExercise from './LogicGridExercise.vue';
import MatchingExercise from './MatchingExercise.vue';
import MemoryRecallExercise from './MemoryRecallExercise.vue';
import MultipleChoiceExercise from './MultipleChoiceExercise.vue';
import NumericExercise from './NumericExercise.vue';
import OpenResponseExercise from './OpenResponseExercise.vue';
import OrderingExercise from './OrderingExercise.vue';
import ReadingExercise from './ReadingExercise.vue';
import SchedulePlanExercise from './SchedulePlanExercise.vue';
import SequenceExercise from './SequenceExercise.vue';
import SimulationExercise from './SimulationExercise.vue';
import TextExercise from './TextExercise.vue';
import TrueFalseExercise from './TrueFalseExercise.vue';
import type { ExerciseType, PublicExercise } from '@/types/exercise';

/** One component per response shape; every exercise type maps to exactly one. */
export const exerciseRegistry: Record<ExerciseType, Component> = {
    single_choice: ChoiceExercise,
    pattern_recognition: ChoiceExercise,
    vocabulary: ChoiceExercise,
    multiple_choice: MultipleChoiceExercise,
    true_false: TrueFalseExercise,
    numeric: NumericExercise,
    text_answer: TextExercise,
    pseudocode: TextExercise,
    sequence_completion: SequenceExercise,
    matching: MatchingExercise,
    ordering: OrderingExercise,
    algorithm_design: OrderingExercise,
    logic_grid: LogicGridExercise,
    memory_recall: MemoryRecallExercise,
    reverse_sequence: MemoryRecallExercise,
    code_tracing: CodeTracingExercise,
    debugging: DebuggingExercise,
    short_programming: ClozeExercise,
    grammar: ClozeExercise,
    reading_comprehension: ReadingExercise,
    case_study: CaseStudyExercise,
    simulation: SimulationExercise,
    diagram: DiagramExercise,
    schedule_plan: SchedulePlanExercise,
    open_response: OpenResponseExercise,
};

export function componentFor(exercise: PublicExercise): Component {
    if (exercise.type === 'vocabulary' && exercise.options.length === 0) {
        return TextExercise;
    }

    return exerciseRegistry[exercise.type];
}
