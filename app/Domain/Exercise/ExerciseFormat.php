<?php

namespace App\Domain\Exercise;

/**
 * Task format, independent of topic and context (docs/GENERAL_COGNITIVE_TRANSFER.md §2). Transfer is measured
 * across formats: a skill counts as transferred when it is answered correctly, at the first attempt, in formats
 * other than the one practised. Existing content gets an inferred format (reviewable); new content declares it.
 */
enum ExerciseFormat: string
{
    case Sequence = 'sequence';
    case Matrix = 'matrix';
    case Scenario = 'scenario';
    case Constraints = 'constraints';
    case Table = 'table';
    case Chart = 'chart';
    case Text = 'text';
    case Argument = 'argument';
    case Code = 'code';
    case Calculation = 'calculation';
    case Estimation = 'estimation';
    case Diagram = 'diagram';
    case Simulation = 'simulation';
    case Plan = 'plan';
    case CaseStudy = 'case';
    case Recall = 'recall';
    case Explanation = 'explanation';

    public function label(): string
    {
        return match ($this) {
            self::Sequence => 'Secuencia',
            self::Matrix => 'Matriz',
            self::Scenario => 'Situación',
            self::Constraints => 'Restricciones',
            self::Table => 'Tabla',
            self::Chart => 'Gráfico',
            self::Text => 'Texto',
            self::Argument => 'Argumento',
            self::Code => 'Código',
            self::Calculation => 'Cálculo',
            self::Estimation => 'Estimación',
            self::Diagram => 'Diagrama',
            self::Simulation => 'Simulación',
            self::Plan => 'Plan',
            self::CaseStudy => 'Caso',
            self::Recall => 'Memoria',
            self::Explanation => 'Explicación',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $f) => $f->value, self::cases());
    }

    /**
     * Format of content written before v1.2, from its type and topic. Types with an intrinsic format win; then
     * the topic family decides. Deterministic, so re-importing never changes it.
     */
    public static function infer(string $type, ?string $topicCode, array $payload = []): self
    {
        $topic = (string) $topicCode;
        $starts = fn (string ...$prefixes) => array_filter($prefixes, fn ($p) => str_starts_with($topic, $p)) !== [];

        $intrinsic = match ($type) {
            'logic_grid' => self::Constraints,
            'memory_recall', 'reverse_sequence' => self::Recall,
            'code_tracing', 'debugging', 'short_programming', 'pseudocode' => self::Code,
            'algorithm_design' => self::Plan,
            'reading_comprehension', 'grammar', 'vocabulary' => self::Text,
            'case_study' => self::CaseStudy,
            'simulation' => self::Simulation,
            'diagram' => self::Diagram,
            'schedule_plan' => self::Plan,
            'open_response' => self::Explanation,
            default => null,
        };
        if ($intrinsic) {
            return $intrinsic;
        }
        if ($type === 'text_answer' && ($payload['open'] ?? false)) {
            return self::Explanation;
        }
        if (in_array($type, ['sequence_completion', 'pattern_recognition'], true)) {
            return $starts('abs.matrices', 'vm.') ? self::Matrix : self::Sequence;
        }

        return match (true) {
            $starts('abs.matrices') => self::Matrix,
            $starts('abs.', 'math.sequences') => self::Sequence,
            $starts('logic.constraints', 'logic.combined') => self::Constraints,
            $starts('logic.truth_tables') => self::Table,
            $starts('logic.', 'verb.inference') => self::Scenario,
            $starts('ct.') => self::Argument,
            $starts('info.charts') => self::Chart,
            $starts('info.', 'instr.', 'en.', 'verb.') => self::Text,
            $starts('math.applied', 'math.applied_probability', 'math.percentages', 'math.proportions') => $type === 'numeric' ? self::Calculation : self::Scenario,
            $starts('math.') => self::Calculation,
            $starts('sp2.', 'sp3.', 'vm.visualization') => self::Diagram,
            $starts('wm.', 'vm.') => self::Recall,
            $starts('attention.', 'ps.') => self::Table,
            $starts('comp.decomposition', 'solve.optimization') => self::Plan,
            $starts('comp.', 'prog.') => self::Code,
            $starts('design.', 'app.', 'solve.') => self::CaseStudy,
            $type === 'ordering' => self::Plan,
            $type === 'numeric' => self::Calculation,
            default => self::Scenario,
        };
    }
}
