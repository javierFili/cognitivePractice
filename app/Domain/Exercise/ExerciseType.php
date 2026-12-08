<?php

namespace App\Domain\Exercise;

use App\Domain\Exercise\Evaluators\CaseStudyEvaluator;
use App\Domain\Exercise\Evaluators\ChoiceEvaluator;
use App\Domain\Exercise\Evaluators\ClozeEvaluator;
use App\Domain\Exercise\Evaluators\CodeOutputEvaluator;
use App\Domain\Exercise\Evaluators\DebuggingEvaluator;
use App\Domain\Exercise\Evaluators\DiagramEvaluator;
use App\Domain\Exercise\Evaluators\LogicGridEvaluator;
use App\Domain\Exercise\Evaluators\MatchingEvaluator;
use App\Domain\Exercise\Evaluators\MultipleChoiceEvaluator;
use App\Domain\Exercise\Evaluators\MultiQuestionEvaluator;
use App\Domain\Exercise\Evaluators\NumericEvaluator;
use App\Domain\Exercise\Evaluators\OpenResponseEvaluator;
use App\Domain\Exercise\Evaluators\OrderingEvaluator;
use App\Domain\Exercise\Evaluators\RecallEvaluator;
use App\Domain\Exercise\Evaluators\RubricEvaluator;
use App\Domain\Exercise\Evaluators\SchedulePlanEvaluator;
use App\Domain\Exercise\Evaluators\SequenceEvaluator;
use App\Domain\Exercise\Evaluators\SimulationEvaluator;
use App\Domain\Exercise\Evaluators\TextEvaluator;
use App\Domain\Exercise\Evaluators\TrueFalseEvaluator;

enum ExerciseType: string
{
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case Numeric = 'numeric';
    case TextAnswer = 'text_answer';
    case SequenceCompletion = 'sequence_completion';
    case Matching = 'matching';
    case Ordering = 'ordering';
    case LogicGrid = 'logic_grid';
    case MemoryRecall = 'memory_recall';
    case ReverseSequence = 'reverse_sequence';
    case PatternRecognition = 'pattern_recognition';
    case CodeTracing = 'code_tracing';
    case Pseudocode = 'pseudocode';
    case AlgorithmDesign = 'algorithm_design';
    case Debugging = 'debugging';
    case ShortProgramming = 'short_programming';
    case ReadingComprehension = 'reading_comprehension';
    case Grammar = 'grammar';
    case Vocabulary = 'vocabulary';
    // Level 4 — Integración Cognitiva Avanzada (v1.2).
    case CaseStudy = 'case_study';
    case Simulation = 'simulation';
    case Diagram = 'diagram';
    case SchedulePlan = 'schedule_plan';
    case OpenResponse = 'open_response';

    /** @return class-string<Contracts\ExerciseEvaluator> */
    public function evaluatorClass(?ExerciseDefinition $definition = null): string
    {
        return match ($this) {
            self::SingleChoice, self::PatternRecognition => ChoiceEvaluator::class,
            self::Vocabulary => ($definition && $definition->options === []) ? TextEvaluator::class : ChoiceEvaluator::class,
            self::MultipleChoice => MultipleChoiceEvaluator::class,
            self::TrueFalse => TrueFalseEvaluator::class,
            self::Numeric => NumericEvaluator::class,
            self::TextAnswer => ($definition && ($definition->payload['open'] ?? false)) ? RubricEvaluator::class : TextEvaluator::class,
            self::SequenceCompletion => SequenceEvaluator::class,
            self::Matching => MatchingEvaluator::class,
            self::Ordering, self::AlgorithmDesign => OrderingEvaluator::class,
            self::LogicGrid => LogicGridEvaluator::class,
            self::MemoryRecall, self::ReverseSequence => RecallEvaluator::class,
            self::CodeTracing => CodeOutputEvaluator::class,
            self::Pseudocode => RubricEvaluator::class,
            self::Debugging => DebuggingEvaluator::class,
            self::ShortProgramming, self::Grammar => ClozeEvaluator::class,
            self::ReadingComprehension => MultiQuestionEvaluator::class,
            self::CaseStudy => CaseStudyEvaluator::class,
            self::Simulation => SimulationEvaluator::class,
            self::Diagram => DiagramEvaluator::class,
            self::SchedulePlan => SchedulePlanEvaluator::class,
            self::OpenResponse => OpenResponseEvaluator::class,
        };
    }

    public function usesOptions(): bool
    {
        return in_array($this, [self::SingleChoice, self::MultipleChoice, self::PatternRecognition, self::Vocabulary, self::Debugging], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::SingleChoice => 'Opción única',
            self::MultipleChoice => 'Opción múltiple',
            self::TrueFalse => 'Verdadero / falso',
            self::Numeric => 'Respuesta numérica',
            self::TextAnswer => 'Respuesta escrita',
            self::SequenceCompletion => 'Completar secuencia',
            self::Matching => 'Relacionar',
            self::Ordering => 'Ordenar',
            self::LogicGrid => 'Cuadrícula lógica',
            self::MemoryRecall => 'Memoria',
            self::ReverseSequence => 'Secuencia inversa',
            self::PatternRecognition => 'Patrones',
            self::CodeTracing => 'Trazado de código',
            self::Pseudocode => 'Pseudocódigo',
            self::AlgorithmDesign => 'Diseño de algoritmo',
            self::Debugging => 'Depuración',
            self::ShortProgramming => 'Reto de programación',
            self::ReadingComprehension => 'Comprensión lectora',
            self::Grammar => 'Gramática',
            self::Vocabulary => 'Vocabulario',
            self::CaseStudy => 'Caso multipaso',
            self::Simulation => 'Simulación',
            self::Diagram => 'Diagrama',
            self::SchedulePlan => 'Planificación',
            self::OpenResponse => 'Respuesta abierta',
        };
    }

    /** Types whose response can be graded fully deterministically (no rubric). */
    public function isObjective(?ExerciseDefinition $definition = null): bool
    {
        return ! in_array($this->evaluatorClass($definition), [RubricEvaluator::class, OpenResponseEvaluator::class], true);
    }
}
