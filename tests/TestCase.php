<?php

namespace Tests;

use App\Models\Event;
use App\Models\EventClass;
use App\Models\User;
use App\Support\AntiSpam;
use Database\Factories\TicketImageFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('tickets.disk'));
    }

    private ?User $adminUser = null;

    protected function admin(): User
    {
        return $this->adminUser ??= User::factory()->create(['is_admin' => true, 'email' => 'admin@test.example']);
    }

    /** @return array{0:Event,1:EventClass} */
    protected function makeEvent(int $capacity = 10, array $attrs = []): array
    {
        $event = Event::factory()->create($attrs + ['min_amount' => 1200]);
        $class = EventClass::factory()->create(['event_id' => $event->id, 'capacity' => $capacity, 'name' => 'Clase 1']);

        return [$event, $class];
    }

    protected function ticketBytes(array $opts = []): string
    {
        return TicketImageFactory::make($opts);
    }

    protected function upload(array $opts = [], string $name = 'ticket.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->ticketBytes($opts));
    }

    protected function uploadBytes(string $bytes, string $name = 'ticket.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    protected function payload(EventClass $class, array $over = []): array
    {
        static $n = 0;
        $n++;

        return $over + [
            'name' => 'Persona Prueba '.$n,
            'email' => "persona{$n}@example.com",
            'phone' => '5512345678',
            'event_class_id' => $class->id,
            'folio' => 'A-'.(100000 + $n),
            'store' => 'Tienda Centro',
            'purchase_date' => now()->subDays(2)->toDateString(),
            'total' => '1,500.00',
            'consent' => '1',
            'form_token' => AntiSpam::token(),
            'website' => '',
            'ticket' => $this->upload(['seed' => 1000 + $n, 'folio' => 'A-'.(100000 + $n)]),
        ];
    }
}
