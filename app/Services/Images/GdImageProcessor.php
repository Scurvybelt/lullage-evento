<?php

namespace App\Services\Images;

use GdImage;
use RuntimeException;

class GdImageProcessor implements ImageProcessor
{
    public function dimensions(string $path): ?array
    {
        $info = @getimagesize($path);
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            return null;
        }

        return ['width' => $info[0], 'height' => $info[1]];
    }

    public function blurScore(string $path): float
    {
        $img = $this->load($path);
        $img = $this->scaleToWidth($img, 640);
        imagefilter($img, IMG_FILTER_GRAYSCALE);
        $w = imagesx($img);
        $h = imagesy($img);

        $gray = [];
        for ($y = 0; $y < $h; $y++) {
            $row = [];
            for ($x = 0; $x < $w; $x++) {
                $row[] = imagecolorat($img, $x, $y) & 0xFF;
            }
            $gray[] = $row;
        }
        imagedestroy($img);

        $sum = 0.0;
        $sumSq = 0.0;
        $n = 0;
        for ($y = 1; $y < $h - 1; $y++) {
            for ($x = 1; $x < $w - 1; $x++) {
                $lap = 4 * $gray[$y][$x] - $gray[$y - 1][$x] - $gray[$y + 1][$x] - $gray[$y][$x - 1] - $gray[$y][$x + 1];
                $sum += $lap;
                $sumSq += $lap * $lap;
                $n++;
            }
        }
        if ($n === 0) {
            return 0.0;
        }
        $mean = $sum / $n;

        return round($sumSq / $n - $mean * $mean, 2);
    }

    public function perceptualHash(string $path): string
    {
        $img = $this->load($path);
        $w = imagesx($img);
        $h = imagesy($img);
        $hash = '';
        foreach (range(0, 12) as $pct) { // imagen completa y recortes simétricos de 1 a 12 % por lado
            $mx = (int) round($w * $pct / 100);
            $my = (int) round($h * $pct / 100);
            $hash .= $this->dHash($img, $mx, $my, $w - 2 * $mx, $h - 2 * $my);
        }
        imagedestroy($img);

        return $hash;
    }

    public function storeNormalized(string $source, string $destination, int $maxSide, int $quality): array
    {
        $img = $this->load($source);
        $img = $this->applyOrientation($img, $source);
        $w = imagesx($img);
        $h = imagesy($img);
        $max = max($w, $h);
        if ($max > $maxSide) {
            $ratio = $maxSide / $max;
            $scaled = imagescale($img, max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)), IMG_BICUBIC);
            imagedestroy($img);
            $img = $scaled;
        }
        if (! imagejpeg($img, $destination, $quality)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }
        $out = ['width' => imagesx($img), 'height' => imagesy($img)];
        imagedestroy($img);

        return $out;
    }

    /** dHash 33x32 => 1024 bits => 256 hex. */
    private function dHash(GdImage $img, int $sx, int $sy, int $sw, int $sh): string
    {
        $small = imagecreatetruecolor(33, 32);
        imagecopyresampled($small, $img, 0, 0, $sx, $sy, 33, 32, $sw, $sh);
        imagefilter($small, IMG_FILTER_GRAYSCALE);
        $bits = '';
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $a = imagecolorat($small, $x, $y) & 0xFF;
                $b = imagecolorat($small, $x + 1, $y) & 0xFF;
                $bits .= $a > $b ? '1' : '0';
            }
        }
        imagedestroy($small);
        $hex = '';
        foreach (str_split($bits, 4) as $nibble) {
            $hex .= dechex(bindec($nibble));
        }

        return $hex;
    }

    private function load(string $path): GdImage
    {
        $info = @getimagesize($path);
        if (! $info) {
            throw new RuntimeException('Imagen invÃ¡lida.');
        }
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (! $img) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        return $img;
    }

    private function scaleToWidth(GdImage $img, int $width): GdImage
    {
        if (imagesx($img) <= $width) {
            return $img;
        }
        $scaled = imagescale($img, $width, -1, IMG_BILINEAR_FIXED);
        imagedestroy($img);

        return $scaled;
    }

    private function applyOrientation(GdImage $img, string $path): GdImage
    {
        if (! function_exists('exif_read_data') || (@getimagesize($path)[2] ?? null) !== IMAGETYPE_JPEG) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle === 0) {
            return $img;
        }
        $rot = imagerotate($img, $angle, 0);
        imagedestroy($img);

        return $rot;
    }
}
