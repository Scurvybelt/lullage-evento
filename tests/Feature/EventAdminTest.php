<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\ValidFolio;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EventAdminTest extends TestCase
{
    private function eventPayload(array $over = []): array
    {
        return $over + [
            'name' => 'Evento Nuevo de Prueba', 'starts_at' => '2026-12-20T17:00', 'venue' => 'Sede de prueba',
            'min_amount' => '1500', 'resubmit_deadline' => '2026-12-15T23:59', 'is_active' => '1',
            'arrival_time' => '16:30', 'show_description' => 'Show de prueba',
            'classes' => [['name' => 'Clase A', 'schedule' => '17:30', 'capacity' => 12], ['name' => 'Clase B', 'capacity' => 8]],
        ];
    }

    public function test_create_event_with_classes_and_unique_token(): void
    {
        $this->actingAs($this->admin())->post(route('admin.events.store'), $this->eventPayload())->assertSessionHasNoErrors();

        $e = Event::where('name', 'Evento Nuevo de Prueba')->firstOrFail();
        $this->assertSame(32, strlen($e->token));
        $this->assertSame(['Clase A', 'Clase B'], $e->classes->pluck('name')->all());
        $this->assertSame('1500.00', (string) $e->min_amount);
        $this->assertTrue($e->is_active);
    }

    public function test_validation_requires_name_min_amount_and_a_class(): void
    {
        $this->actingAs($this->admin())->post(route('admin.events.store'), ['name' => ''])
            ->assertSessionHasErrors(['name', 'min_amount', 'classes']);
    }

    public function test_cannot_remove_class_with_registrations(): void
    {
        [$event, $class] = $this->makeEvent();
        Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id]);

        $this->actingAs($this->admin())->put(route('admin.events.update', $event), $this->eventPayload([
            'classes' => [['name' => 'Otra', 'capacity' => 5]],
        ]))->assertSessionHasErrors('classes');
        $this->assertTrue($class->fresh()->exists);
    }

    public function test_qr_page_and_svg_download_encode_the_event_link(): void
    {
        [$event] = $this->makeEvent();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.events.qr', $event))->assertOk()->assertSee('<svg', false)->assertSee($event->publicUrl());
        $svg = $this->actingAs($admin)->get(route('admin.events.qr', [$event, 'descargar' => 1]));
        $svg->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $svg->getContent());
        $this->assertStringContainsString('attachment', $svg->headers->get('Content-Disposition'));
    }

    public function test_import_valid_folios_csv_and_use_them_in_verification(): void
    {
        [$event, $class] = $this->makeEvent();
        $csv = "folio,total,tienda\nA-100,1500.00,Centro\nA 200,1800,Sur\n\nB300\n";
        $file = UploadedFile::fake()->createWithContent('folios.csv', $csv);

        $this->actingAs($this->admin())->post(route('admin.events.folios', $event), ['csv' => $file])->assertSessionHas('status');
        $this->assertEqualsCanonicalizing(['A100', 'A200', 'B300'], ValidFolio::pluck('folio_normalized')->all());

        // Registro con folio que existe y otro que no existe
        $this->post(route('register.store', $event->token), $this->payload($class, ['folio' => 'a-100', 'total' => '1500']))->assertSessionHasNoErrors();
        $this->post(route('register.store', $event->token), $this->payload($class, ['folio' => 'ZZZ-1']))->assertSessionHasNoErrors();
        $statuses = Registration::with('submission')->get()->map(fn ($r) => collect($r->submission->checks)->firstWhere('key', 'sales')['status'])->all();
        $this->assertSame(['pass', 'fail'], $statuses);
    }

    public function test_maintenance_url_is_protected_by_secret_token(): void
    {
        $this->get('/mantenimiento/incorrecto/tareas')->assertNotFound();
        $this->get('/mantenimiento/token-de-prueba/desconocida')->assertNotFound();
        $this->get('/mantenimiento/token-de-prueba/cache')->assertOk();
        $this->get('/mantenimiento/token-de-prueba/migrar')->assertOk()->assertSee('OK');

        config(['tickets.maintenance_token' => '']);
        $this->get('/mantenimiento//tareas')->assertNotFound();
    }
}
