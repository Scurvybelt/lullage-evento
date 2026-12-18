<?php

namespace App\Support;

class ExifSummary
{
    /** Extrae los metadatos relevantes de una foto antes de que la copia guardada los pierda. */
    public static function fromFile(string $path): array
    {
        $empty = ['has_exif' => false];
        if (! function_exists('exif_read_data') || (@getimagesize($path)[2] ?? null) !== IMAGETYPE_JPEG) {
            return $empty;
        }
        $e = @exif_read_data($path, 'ANY_TAG', false);
        if (! is_array($e) || (! isset($e['Software']) && ! isset($e['DateTimeOriginal']) && ! isset($e['DateTime']) && ! isset($e['Model']))) {
            return $empty;
        }
        $raw = $e['DateTimeOriginal'] ?? $e['DateTime'] ?? null;
        $date = null;
        if ($raw && preg_match('/^(\d{4}):(\d{2}):(\d{2}) (\d{2}:\d{2}:\d{2})/', $raw, $m)) {
            $date = "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}";
        }

        return [
            'has_exif' => true,
            'software' => isset($e['Software']) ? mb_substr((string) $e['Software'], 0, 120) : null,
            'datetime_original' => $date,
            'make' => isset($e['Make']) ? mb_substr((string) $e['Make'], 0, 60) : null,
            'model' => isset($e['Model']) ? mb_substr((string) $e['Model'], 0, 60) : null,
        ];
    }
}
