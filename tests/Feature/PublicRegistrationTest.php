<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Mail\RegistrationNotification;
use App\Models\Registration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    public function test_home_shows_brand_and_registration_button_when_one_event_is_open(): void
    {
        [$event] = $this->makeEvent();

        $this->get('/')->assertOk()->assertSee('Lullage')->assertSee('te avisamos por correo')
            ->assertSee($event->publicUrl(), false);
    }

    public function test_home_without_events_shows_coming_soon(): void
    {
        $this->get('/')->assertOk()->assertSee('Pronto anunciaremos');
    }

    public function test_event_link_shows_form_and_unknown_or_closed_events_do_not(): void
    {
        [$event] = $this->makeEvent();
        $this->get(route('register.show', $event->token))->assertOk()->assertSee('Foto del ticket')->assertSee('aviso de privacidad');
        $this->get('/e/no-existe')->assertNotFound();

        $event->update(['is_active' => false]);
        $this->get(route('register.show', $event->token))->assertForbidden()->assertSee('no está disponible');
    }

    public function test_successful_registration_stores_private_image_sets_in_review_and_sends_confirmation(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent();
        $data = $this->payload($class, ['email' => 'Ana@Example.com', 'total' => '$1,850.50']);

        $res = $this->post(route('register.store', $event->token), $data);

        $r = Registration::firstOrFail();
        $res->assertRedirect(route('registration.received', $r->access_token));
        $this->assertSame(RegistrationStatus::EnRevision, $r->status);
        $this->assertSame('ana@example.com', $r->email);
        $this->assertNotNull($r->consent_at);
        $this->assertSame('1850.50', (string) $r->submission->total);
        $this->assertCount(6, $r->submission->checks, 'corrieron los 6 filtros');

        // Imagen privada: en el disco privado, no accesible por URL pública
        Storage::disk('local')->assertExists($r->submission->path);
        $this->assertStringStartsWith('tickets/', $r->submission->path);
        $this->assertStringNotContainsString('ticket.jpg', $r->submission->path, 'el archivo se renombra');
        $this->get('/storage/'.$r->submission->path)->assertNotFound();

        Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'received' && $m->hasTo('ana@example.com'));
        Mail::assertQueuedCount(1);

        $this->get(route('registration.received', $r->access_token))->assertOk()->assertSee('Recibimos tu ticket');
        $this->get(route('status.show', $r->access_token))->assertOk()->assertSee('En revisión');
        $this->assertSame(['registro', 'verificacion'], $r->histories->pluck('action')->all());
    }

    public function test_validation_errors_are_reported_in_spanish(): void
    {
        [$event, $class] = $this->makeEvent();

        $res = $this->post(route('register.store', $event->token), [
            'form_token' => $this->payload($class)['form_token'],
        ]);

        $res->assertSessionHasErrors(['name', 'email', 'phone', 'folio', 'store', 'purchase_date', 'total', 'ticket', 'consent', 'event_class_id']);
        $this->assertSame(0, Registration::count());
    }

    public function test_rejects_non_image_oversized_and_fake_extension_files(): void
    {
        [$event, $class] = $this->makeEvent();
        $post = fn (UploadedFile $f) => $this->post(route('register.store', $event->token), $this->payload($class, ['ticket' => $f]));

        $post(UploadedFile::fake()->createWithContent('ticket.pdf', '%PDF-1.4 hola'))->assertSessionHasErrors('ticket');
        $post(UploadedFile::fake()->createWithContent('ticket.jpg', 'esto es texto, no una imagen'))->assertSessionHasErrors('ticket');
        $post(UploadedFile::fake()->createWithContent('ticket.jpg', '<?php echo 1;'))->assertSessionHasErrors('ticket');
        $post(UploadedFile::fake()->create('grande.jpg', 11 * 1024, 'image/jpeg'))->assertSessionHasErrors('ticket');
        $this->assertSame(0, Registration::count());
    }

    public function test_png_and_webp_are_accepted(): void
    {
        [$event, $class] = $this->makeEvent();
        $png = \Database\Factories\TicketImageFactory::png($this->ticketBytes(['seed' => 7]));
        $this->post(route('register.store', $event->token), $this->payload($class, ['ticket' => $this->uploadBytes($png, 'x.png')]))->assertSessionHasNoErrors();

        ob_start();
        imagewebp(imagecreatefromstring($this->ticketBytes(['seed' => 8])));
        $webp = ob_get_clean();
        $this->post(route('register.store', $event->token), $this->payload($class, ['ticket' => $this->uploadBytes($webp, 'x.webp')]))->assertSessionHasNoErrors();
        $this->assertSame(2, Registration::count());
    }

    public function test_requires_consent_and_blocks_spam_traps(): void
    {
        [$event, $class] = $this->makeEvent();

        $this->post(route('register.store', $event->token), $this->payload($class, ['consent' => null]))->assertSessionHasErrors('consent');
        $this->post(route('register.store', $event->token), $this->payload($class, ['website' => 'http://spam']))->assertSessionHasErrors('captcha');
        $this->post(route('register.store', $event->token), $this->payload($class, ['form_token' => 'basura']))->assertSessionHasErrors('captcha');

        config(['tickets.min_form_seconds' => 60]);
        $this->post(route('register.store', $event->token), $this->payload($class))->assertSessionHasErrors('captcha');
        $this->assertSame(0, Registration::count());
    }

    public function test_one_active_registration_per_email_per_event(): void
    {
        [$event, $class] = $this->makeEvent();
        $this->post(route('register.store', $event->token), $this->payload($class, ['email' => 'dup@example.com']))->assertSessionHasNoErrors();

        $this->post(route('register.store', $event->token), $this->payload($class, ['email' => 'DUP@example.com']))->assertSessionHasErrors('email');
        $this->assertSame(1, Registration::count());

        // Si fue rechazado, ya puede volver a registrarse
        Registration::first()->update(['status' => RegistrationStatus::Rechazado]);
        $this->post(route('register.store', $event->token), $this->payload($class, ['email' => 'dup@example.com']))->assertSessionHasNoErrors();
        $this->assertSame(2, Registration::count());
    }

    public function test_class_must_belong_to_the_event(): void
    {
        [$event] = $this->makeEvent();
        [, $otherClass] = $this->makeEvent();

        $this->post(route('register.store', $event->token), $this->payload($otherClass))->assertSessionHasErrors('event_class_id');
    }

    public function test_registration_is_rate_limited(): void
    {
        [$event, $class] = $this->makeEvent();
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('register.store', $event->token), ['x' => 1]);
        }
        $this->post(route('register.store', $event->token), $this->payload($class))->assertStatus(429);
    }

    public function test_status_link_with_invalid_or_expired_token(): void
    {
        $this->get('/estado/inexistente')->assertNotFound();
        $r = Registration::factory()->create(['access_expires_at' => now()->subDay()]);
        $this->get(route('status.show', $r->access_token))->assertStatus(410);
    }

    public function test_status_page_shows_waitlist_position(): void
    {
        [$event, $class] = $this->makeEvent(1);
        $first = Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id, 'status' => RegistrationStatus::ListaDeEspera, 'waitlisted_at' => now()->subHour()]);
        $second = Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id, 'status' => RegistrationStatus::ListaDeEspera, 'waitlisted_at' => now()]);

        $this->get(route('status.show', $second->access_token))->assertSee('lista de espera')->assertSeeInOrder(['Tu lugar en la lista', '2']);
        $this->get(route('status.show', $first->access_token))->assertSeeInOrder(['Tu lugar en la lista', '1']);
    }

    public function test_security_headers_and_no_cache_on_token_pages(): void
    {
        $r = Registration::factory()->create();
        $res = $this->get(route('status.show', $r->access_token));
        $res->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_privacy_page_exists(): void
    {
        $this->get('/privacidad')->assertOk()->assertSee('Aviso de privacidad')->assertSee('ARCO');
    }
}
