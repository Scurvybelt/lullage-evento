<?php

namespace Database\Factories;

use App\Models\Registration;
use App\Models\TicketSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TicketSubmission> */
class TicketSubmissionFactory extends Factory
{
    protected $model = TicketSubmission::class;

    public function definition(): array
    {
        $folio = strtoupper(fake()->bothify('A-######'));
        $store = 'Tienda ejemplo';

        return [
            'registration_id' => Registration::factory(),
            'folio' => $folio,
            'folio_normalized' => TicketSubmission::normalizeFolio($folio),
            'store' => $store,
            'store_normalized' => TicketSubmission::normalizeStore($store),
            'purchase_date' => now()->subDays(2)->toDateString(),
            'total' => 1500,
            'path' => 'tickets/fake/'.fake()->uuid().'.jpg',
            'sha256' => hash('sha256', fake()->uuid()),
            'phash' => bin2hex(random_bytes(1664)),
            'mime' => 'image/jpeg',
            'file_size' => 400_000,
            'width' => 900,
            'height' => 1300,
            'blur_score' => 800,
            'exif' => ['has_exif' => false],
        ];
    }
}
