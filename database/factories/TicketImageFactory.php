<?php

namespace Database\Factories;

/**
 * Genera fotos de ticket falsas (solo para pruebas y datos de ejemplo). Requiere GD.
 */
class TicketImageFactory
{
    private const ITEMS = [
        'JABON FACIAL', 'SERUM ANTIMANCHAS', 'CREMA NOCHE', 'PROTECTOR SOLAR', 'TONICO',
        'MASCARILLA', 'LIMPIADOR', 'CONTORNO OJOS', 'EXFOLIANTE', 'CREMA MANOS',
        'AGUA MICELAR', 'GEL REFRESCANTE', 'BALSAMO LABIAL', 'KIT VIAJE', 'AMPOLLETAS',
    ];

    /**
     * @param  array{seed?:int,folio?:string,total?:float,store?:string,date?:string,blur?:bool,width?:int,quality?:int}  $o
     */
    public static function make(array $o = []): string
    {
        $o += ['seed' => 1, 'folio' => 'A-100234', 'total' => 1500.00, 'store' => 'TIENDA EJEMPLO', 'date' => '2026-01-10',
            'blur' => false, 'width' => 900, 'quality' => 88];
        mt_srand($o['seed']);

        $W = 900;
        $H = 1300;
        $img = imagecreatetruecolor($W, $H);
        // Mesa con ruido
        $table = imagecolorallocate($img, 92 + mt_rand(0, 20), 72 + mt_rand(0, 15), 58);
        imagefill($img, 0, 0, $table);
        for ($i = 0; $i < 900; $i++) {
            $c = imagecolorallocate($img, 70 + mt_rand(0, 50), 55 + mt_rand(0, 40), 40 + mt_rand(0, 30));
            imageline($img, 0, $y = mt_rand(0, $H), $W, $y + mt_rand(-3, 3), $c);
        }
        $paper = imagecolorallocate($img, 246, 245, 240);
        $left = 130 + mt_rand(0, 40);
        imagefilledrectangle($img, $left, 50, $left + 600, 1250, $paper);
        $ink = imagecolorallocate($img, 20, 20, 20);

        $lines = ['LULLAGE COSMETICA', $o['store'], '--------------------------', 'FOLIO: '.$o['folio'], 'FECHA: '.$o['date'], '--------------------------'];
        $n = mt_rand(8, 14);
        for ($i = 0; $i < $n; $i++) {
            $name = self::ITEMS[mt_rand(0, count(self::ITEMS) - 1)];
            $lines[] = sprintf('%d x %-18s %8.2f', mt_rand(1, 3), $name, mt_rand(5000, 60000) / 100);
        }
        $lines[] = '--------------------------';
        $lines[] = sprintf('TOTAL  $%s', number_format($o['total'], 2));
        $lines[] = 'GRACIAS POR SU COMPRA';

        $y = 90;
        foreach ($lines as $line) {
            $tw = strlen($line) * 9;
            $tmp = imagecreatetruecolor($tw, 16);
            imagefill($tmp, 0, 0, $paper);
            imagestring($tmp, 5, 0, 0, $line, $ink);
            imagecopyresized($img, $tmp, $left + 25, $y, 0, 0, $tw * 2, 32, $tw, 16);
            imagedestroy($tmp);
            $y += 52;
        }
        // Código de barras dependiente de la semilla
        $x = $left + 40;
        while ($x < $left + 560) {
            $w = mt_rand(1, 5);
            imagefilledrectangle($img, $x, $y + 30, $x + $w, $y + 140, $ink);
            $x += $w + mt_rand(2, 6);
        }

        if ($o['blur']) {
            $small = imagescale($img, intdiv($W, 9), intdiv($H, 9), IMG_BILINEAR_FIXED);
            imagedestroy($img);
            $img = imagescale($small, $W, $H, IMG_BILINEAR_FIXED);
            imagedestroy($small);
        }

        return self::encode($img, $o['quality']);
    }

    /** Recorta un porcentaje por lado (offset opcional para recorte asimétrico). */
    public static function crop(string $bytes, float $percent, float $offsetX = 0.0, float $offsetY = 0.0): string
    {
        $src = imagecreatefromstring($bytes);
        $w = imagesx($src);
        $h = imagesy($src);
        $cx = (int) round($w * $percent);
        $cy = (int) round($h * $percent);
        $out = imagecrop($src, [
            'x' => (int) ($cx + $w * $offsetX), 'y' => (int) ($cy + $h * $offsetY),
            'width' => $w - 2 * $cx, 'height' => $h - 2 * $cy,
        ]);

        return self::encode($out, 90);
    }

    /** Recomprime y reduce (como WhatsApp). */
    public static function recompress(string $bytes, int $quality = 55, float $scale = 0.7): string
    {
        $src = imagecreatefromstring($bytes);
        $out = imagescale($src, (int) (imagesx($src) * $scale), (int) (imagesy($src) * $scale));

        return self::encode($out, $quality);
    }

    public static function png(string $bytes): string
    {
        $src = imagecreatefromstring($bytes);
        ob_start();
        imagepng($src);

        return ob_get_clean();
    }

    private static function encode($img, int $quality): string
    {
        ob_start();
        imagejpeg($img, null, $quality);
        $data = ob_get_clean();
        imagedestroy($img);

        return $data;
    }
}
