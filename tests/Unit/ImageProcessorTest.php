<?php

namespace Tests\Unit;

use App\Services\Images\ImageProcessor;
use App\Support\PerceptualHash;
use Database\Factories\TicketImageFactory as Img;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    private ImageProcessor $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->p = app(ImageProcessor::class);
    }

    private function file(string $bytes): string
    {
        $f = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($f, $bytes);

        return $f;
    }

    public function test_sharp_ticket_scores_far_higher_than_blurred(): void
    {
        $sharp = $this->p->blurScore($this->file(Img::make(['seed' => 5])));
        $blurred = $this->p->blurScore($this->file(Img::make(['seed' => 5, 'blur' => true])));

        $this->assertGreaterThan(config('tickets.blur_review_below'), $sharp);
        $this->assertLessThan(config('tickets.blur_fail_below'), $blurred);
    }

    public function test_dimensions_and_invalid_files(): void
    {
        $this->assertSame(['width' => 900, 'height' => 1300], $this->p->dimensions($this->file(Img::make())));
        $this->assertNull($this->p->dimensions($this->file('esto no es una imagen')));
    }

    public function test_hash_detects_recompressed_and_cropped_copies_but_not_other_tickets(): void
    {
        $original = Img::make(['seed' => 1, 'folio' => 'A-1', 'total' => 1037]);
        $h = fn (string $b) => $this->p->perceptualHash($this->file($b));
        $base = $h($original);
        $max = config('tickets.phash_fail_max');

        $this->assertSame(0, PerceptualHash::bestDistance($base, $h($original)));
        $this->assertLessThanOrEqual($max, PerceptualHash::bestDistance($base, $h(Img::recompress($original, 55, 0.7))), 'recomprimida');
        $this->assertLessThanOrEqual($max, PerceptualHash::bestDistance($base, $h(Img::png($original))), 'png');
        foreach ([0.03, 0.05, 0.07, 0.10] as $crop) {
            $this->assertLessThanOrEqual($max, PerceptualHash::bestDistance($base, $h(Img::crop($original, $crop))), "recorte {$crop}");
        }
        foreach ([2, 3, 4, 5] as $seed) {
            $other = $h(Img::make(['seed' => $seed, 'folio' => "B-{$seed}", 'total' => 900 + $seed]));
            $this->assertGreaterThan(config('tickets.phash_review_max'), PerceptualHash::bestDistance($base, $other), "ticket distinto {$seed}");
        }
    }

    public function test_normalized_copy_is_reduced_jpeg_without_metadata(): void
    {
        $src = $this->file(Img::make(['width' => 900]));
        $dst = tempnam(sys_get_temp_dir(), 'out');
        $dims = $this->p->storeNormalized($src, $dst, 600, 80);

        $this->assertSame(600, max($dims['width'], $dims['height']));
        $this->assertSame(IMAGETYPE_JPEG, getimagesize($dst)[2]);
    }
}
