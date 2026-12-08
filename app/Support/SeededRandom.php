<?php

namespace App\Support;

/**
 * Deterministic PRNG (xorshift32) independent from PHP's global mt_rand state, so that the same seed always
 * produces the same sequence (reproducible session queues and procedural content).
 */
final class SeededRandom
{
    private int $state;

    public function __construct(string|int $seed)
    {
        $this->state = (is_int($seed) ? $seed : crc32($seed)) & 0xFFFFFFFF;
        if ($this->state === 0) {
            $this->state = 0x9E3779B9;
        }
    }

    public function next(): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= ($x >> 17);
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x & 0xFFFFFFFF;

        return $this->state;
    }

    /** Integer in [min, max]. */
    public function int(int $min, int $max): int
    {
        return $min + ($this->next() % ($max - $min + 1));
    }

    public function float(): float
    {
        return $this->next() / 0xFFFFFFFF;
    }

    /** @template T @param list<T> $items @return T */
    public function pick(array $items): mixed
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    /** @template T @param list<T> $items @return list<T> */
    public function shuffle(array $items): array
    {
        $items = array_values($items);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }
}
