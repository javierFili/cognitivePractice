<?php

namespace App\Domain\Content;

/**
 * Error taxonomy (ADAPTIVE_ENGINE_SPEC.md §3), aligned with the owner's external evaluation report.
 * `group()` maps each type to the five categories shown to the learner plus "reasoning".
 */
enum ErrorCategory: string
{
    case Conceptual = 'conceptual';
    case Procedural = 'procedural';
    case Interpretation = 'interpretation';
    case Memory = 'memory';
    case Attention = 'attention';
    case Reasoning = 'reasoning';
    case Haste = 'haste';
    case Timeout = 'timeout';
    case Incomplete = 'incomplete';
    case Strategy = 'strategy';
    case Unknown = 'unknown';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function group(): string
    {
        return match ($this) {
            self::Conceptual => 'conceptual',
            self::Procedural, self::Incomplete => 'calculation',
            self::Interpretation => 'interpretation',
            self::Memory => 'memory',
            self::Attention, self::Haste => 'attention',
            self::Reasoning => 'reasoning',
            default => 'other',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Conceptual => 'Conceptual',
            self::Procedural => 'Cálculo',
            self::Interpretation => 'Interpretación',
            self::Memory => 'Memoria',
            self::Attention => 'Atención',
            self::Reasoning => 'Razonamiento',
            self::Haste => 'Precipitación',
            self::Timeout => 'Falta de tiempo',
            self::Incomplete => 'Respuesta incompleta',
            self::Strategy => 'Sin estrategia',
            self::Unknown => 'Sin clasificar',
        };
    }

    public const GROUP_LABELS = [
        'conceptual' => 'Conceptual', 'calculation' => 'Cálculo', 'interpretation' => 'Interpretación',
        'memory' => 'Memoria', 'attention' => 'Atención', 'reasoning' => 'Razonamiento', 'other' => 'Otros',
    ];
}
