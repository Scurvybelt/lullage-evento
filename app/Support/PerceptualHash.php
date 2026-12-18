<?php

namespace App\Support;

/**
 * Compara huellas generadas por ImageProcessor::perceptualHash(): bloques de 256 hex (1024 bits).
 * El primer bloque es la imagen completa; los demás son versiones recortadas 1–12 % por lado.
 */
class PerceptualHash
{
    public const BLOCK = 256;

    /** Distancia de Hamming entre dos bloques hex de igual longitud. */
    public static function distance(string $a, string $b): int
    {
        $x = hex2bin($a) ^ hex2bin($b);
        $d = 0;
        foreach (count_chars($x, 1) as $byte => $count) {
            $d += self::POP[$byte] * $count;
        }

        return $d;
    }

    /**
     * Menor distancia entre dos huellas: completa vs completa, o completa contra una versión recortada
     * de la otra (detecta la misma foto recortada hasta ~12 % por lado, o recomprimida/reducida).
     */
    public static function bestDistance(string $a, string $b): int
    {
        $A = str_split($a, self::BLOCK);
        $B = str_split($b, self::BLOCK);
        $best = self::distance($A[0], $B[0]);
        for ($i = 1, $n = min(count($A), count($B)); $i < $n; $i++) {
            $best = min($best, self::distance($A[$i], $B[0]), self::distance($A[0], $B[$i]));
        }

        return $best;
    }

    /** Bits en cada byte (0–255). */
    private const POP = [
        0, 1, 1, 2, 1, 2, 2, 3, 1, 2, 2, 3, 2, 3, 3, 4, 1, 2, 2, 3, 2, 3, 3, 4, 2, 3, 3, 4, 3, 4, 4, 5,
        1, 2, 2, 3, 2, 3, 3, 4, 2, 3, 3, 4, 3, 4, 4, 5, 2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6,
        1, 2, 2, 3, 2, 3, 3, 4, 2, 3, 3, 4, 3, 4, 4, 5, 2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6,
        2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6, 3, 4, 4, 5, 4, 5, 5, 6, 4, 5, 5, 6, 5, 6, 6, 7,
        1, 2, 2, 3, 2, 3, 3, 4, 2, 3, 3, 4, 3, 4, 4, 5, 2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6,
        2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6, 3, 4, 4, 5, 4, 5, 5, 6, 4, 5, 5, 6, 5, 6, 6, 7,
        2, 3, 3, 4, 3, 4, 4, 5, 3, 4, 4, 5, 4, 5, 5, 6, 3, 4, 4, 5, 4, 5, 5, 6, 4, 5, 5, 6, 5, 6, 6, 7,
        3, 4, 4, 5, 4, 5, 5, 6, 4, 5, 5, 6, 5, 6, 6, 7, 4, 5, 5, 6, 5, 6, 6, 7, 5, 6, 6, 7, 6, 7, 7, 8,
    ];
}
