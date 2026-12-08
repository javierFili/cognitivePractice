<?php

namespace App\Support;

/**
 * Tiny, safe arithmetic evaluator (no eval): numbers, + - * / ^, parentheses and floor/ceil/round/sqrt/abs/min/max.
 * Used to re-check numeric answers of generated exercises that declare an `expression`.
 */
final class ArithmeticExpression
{
    private array $tokens = [];

    private int $pos = 0;

    public static function evaluate(string $expression): ?float
    {
        try {
            $parser = new self;
            $parser->tokens = self::tokenize($expression);
            $value = $parser->expr();

            return $parser->pos === count($parser->tokens) && is_finite($value) ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function tokenize(string $s): array
    {
        $s = str_replace(['×', '÷', '−'], ['*', '/', '-'], $s);
        preg_match_all('/\s*(\d+(?:\.\d+)?|[a-z]+|[-+*\/^(),])\s*/A', $s, $m);
        if (implode('', $m[0]) !== $s) {
            throw new \InvalidArgumentException('token');
        }

        return $m[1];
    }

    private function peek(): ?string
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function eat(?string $expected = null): string
    {
        $t = $this->tokens[$this->pos++] ?? throw new \InvalidArgumentException('eof');
        if ($expected !== null && $t !== $expected) {
            throw new \InvalidArgumentException('expected');
        }

        return $t;
    }

    private function expr(): float
    {
        $v = $this->term();
        while (in_array($this->peek(), ['+', '-'], true)) {
            $v = $this->eat() === '+' ? $v + $this->term() : $v - $this->term();
        }

        return $v;
    }

    private function term(): float
    {
        $v = $this->unary();
        while (in_array($this->peek(), ['*', '/'], true)) {
            if ($this->eat() === '*') {
                $v *= $this->unary();
            } else {
                $d = $this->unary();
                $v = $d == 0.0 ? throw new \DivisionByZeroError : $v / $d;
            }
        }

        return $v;
    }

    /** Unary minus binds looser than ^ so that -3^2 = -9. */
    private function unary(): float
    {
        if ($this->peek() === '-') {
            $this->eat();

            return -$this->unary();
        }

        return $this->power();
    }

    private function power(): float
    {
        $base = $this->primary();
        if ($this->peek() === '^') {
            $this->eat();

            return $base ** $this->unary();
        }

        return $base;
    }

    private function primary(): float
    {
        $t = $this->eat();
        if (is_numeric($t)) {
            return (float) $t;
        }
        if ($t === '(') {
            $v = $this->expr();
            $this->eat(')');

            return $v;
        }
        $fns = ['floor' => 'floor', 'ceil' => 'ceil', 'round' => 'round', 'sqrt' => 'sqrt', 'abs' => 'abs', 'min' => 'min', 'max' => 'max'];
        if (isset($fns[$t])) {
            $this->eat('(');
            $args = [$this->expr()];
            while ($this->peek() === ',') {
                $this->eat();
                $args[] = $this->expr();
            }
            $this->eat(')');

            return (float) $fns[$t](...$args);
        }
        throw new \InvalidArgumentException('unexpected');
    }
}
