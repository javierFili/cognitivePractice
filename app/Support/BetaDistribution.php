<?php

namespace App\Support;

/**
 * Beta distribution helpers for the lower credible bound L80 (ADAPTIVE_ENGINE_SPEC.md §1).
 * Regularized incomplete beta via Lentz's continued fraction (Numerical Recipes 6.4); quantile by bisection.
 */
final class BetaDistribution
{
    public static function cdf(float $x, float $a, float $b): float
    {
        if ($x <= 0.0) {
            return 0.0;
        }
        if ($x >= 1.0) {
            return 1.0;
        }
        $lnBeta = self::lnGamma($a + $b) - self::lnGamma($a) - self::lnGamma($b);
        $front = exp($lnBeta + $a * log($x) + $b * log(1 - $x));

        return $x < ($a + 1) / ($a + $b + 2)
            ? $front * self::continuedFraction($x, $a, $b) / $a
            : 1 - $front * self::continuedFraction(1 - $x, $b, $a) / $b;
    }

    /** Value q such that P(X ≤ q) = p. */
    public static function quantile(float $p, float $a, float $b): float
    {
        $lo = 0.0;
        $hi = 1.0;
        for ($i = 0; $i < 60; $i++) {
            $mid = ($lo + $hi) / 2;
            if (self::cdf($mid, $a, $b) < $p) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }

        return ($lo + $hi) / 2;
    }

    private static function continuedFraction(float $x, float $a, float $b): float
    {
        $tiny = 1e-30;
        $qab = $a + $b;
        $qap = $a + 1;
        $qam = $a - 1;
        $c = 1.0;
        $d = 1 - $qab * $x / $qap;
        $d = abs($d) < $tiny ? $tiny : $d;
        $d = 1 / $d;
        $h = $d;
        for ($m = 1; $m <= 200; $m++) {
            $m2 = 2 * $m;
            $aa = $m * ($b - $m) * $x / (($qam + $m2) * ($a + $m2));
            $d = 1 + $aa * $d;
            $d = abs($d) < $tiny ? $tiny : $d;
            $c = 1 + $aa / $c;
            $c = abs($c) < $tiny ? $tiny : $c;
            $d = 1 / $d;
            $h *= $d * $c;
            $aa = -($a + $m) * ($qab + $m) * $x / (($a + $m2) * ($qap + $m2));
            $d = 1 + $aa * $d;
            $d = abs($d) < $tiny ? $tiny : $d;
            $c = 1 + $aa / $c;
            $c = abs($c) < $tiny ? $tiny : $c;
            $d = 1 / $d;
            $del = $d * $c;
            $h *= $del;
            if (abs($del - 1) < 3e-12) {
                break;
            }
        }

        return $h;
    }

    /** Lanczos approximation. */
    public static function lnGamma(float $x): float
    {
        $g = [76.18009172947146, -86.50532032941677, 24.01409824083091, -1.231739572450155, 0.1208650973866179e-2, -0.5395239384953e-5];
        $y = $x;
        $tmp = $x + 5.5;
        $tmp -= ($x + 0.5) * log($tmp);
        $ser = 1.000000000190015;
        foreach ($g as $coef) {
            $ser += $coef / ++$y;
        }

        return -$tmp + log(2.5066282746310005 * $ser / $x);
    }
}
