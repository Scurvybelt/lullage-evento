<?php

namespace App\Services\Images;

interface ImageProcessor
{
    /** @return array{width:int,height:int}|null null si no es una imagen decodificable */
    public function dimensions(string $path): ?array;

    /** Varianza del Laplaciano sobre la imagen en grises normalizada a 640 px de ancho. */
    public function blurScore(string $path): float;

    /** Huella perceptual: 13 dHash de 1024 bits (imagen completa y recortes de 1 a 12 % por lado) en hex concatenado. */
    public function perceptualHash(string $path): string;

    /**
     * Guarda una copia JPEG reducida, con orientación corregida y sin metadatos.
     *
     * @return array{width:int,height:int}
     */
    public function storeNormalized(string $source, string $destination, int $maxSide, int $quality): array;
}
