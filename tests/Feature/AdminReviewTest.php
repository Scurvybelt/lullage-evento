<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus as S;
use App\Mail\RegistrationNotification;
use App\Models\Registration;
use App\Models\TicketSubmission;
use App\Services\TicketIngestor;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    private function pending(int $capacity = 10, array $eventAttrs = []): Registration
    {
        [$event, $class] = $this->makeEvent($capacity, $eventAttrs);
        $r = Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id, 'status' => S::EnRevision]);
        $s = app(TicketIngestor::class)->ingest($r, ['folio' => 'A-'.$r->id, 'store' => 'Tienda', 'purchase_date' => now()->subDay()->toDateString(), 'total' => 1500], $this->upload(['seed' => $r->id + 200]));
        app(\App\Services\Verification\TicketVerifier::class)->verify($s);

        return $r;
    }

    private function act(Registration $r, string $action, array $data = [])
    {
        return $this->actingAs($this->admin())->post(route('admin.registrations.act', [$r, $action]), $data);
    }

    public function test_guests_cannot_access_admin_or_ticket_images(): void
    {
        $r = $this->pending();
        $this->get(route('admin.registrations.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.registrations.show', $r))->assertRedirect(route('admin.login'));
        $this->get(route('admin.registrations.ticket', $r))->assertRedirect(route('admin.login'));
        $this->post(route('admin.registrations.act', [$r, 'aprobar']))->assertRedirect(route('admin.login'));
        $this->assertSame(S::EnRevision, $r->fresh()->status);
    }

    public function test_non_admin_users_are_forbidden(): void
    {
        $r = $this->pending();
        $user = \App\Models\User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get(route('admin.registrations.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.registrations.ticket', $r))->assertForbidden();
    }

    public function test_login_and_logout(): void
    {
        $this->admin()->update(['password' => bcrypt('secreta-123')]);
        $this->post(route('admin.login.store'), ['email' => 'admin@test.example', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post(route('admin.login.store'), ['email' => 'admin@test.example', 'password' => 'secreta-123'])->assertRedirect(route('admin.registrations.index'));
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.registrations.index'))->assertRedirect(route('admin.login'));
    }

    public function test_login_blocks_after_five_failed_attempts_but_successful_logins_do_not_count(): void
    {
        $this->admin()->update(['password' => bcrypt('secreta-123')]);
        for ($i = 0; $i < 8; $i++) { // los accesos correctos no consumen el límite
            $this->post(route('admin.login.store'), ['email' => 'admin@test.example', 'password' => 'secreta-123'])->assertRedirect();
            $this->post(route('admin.logout'));
        }
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), ['email' => 'admin@test.example', 'password' => 'mala'])->assertSessionHasErrors('email');
        }
        $res = $this->post(route('admin.login.store'), ['email' => 'admin@test.example', 'password' => 'secreta-123']);
        $res->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_sees_ticket_image_privately_with_filters_on_detail(): void
    {
        $r = $this->pending();
        $admin = $this->admin();

        $res = $this->actingAs($admin)->get(route('admin.registrations.ticket', $r));
        $res->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));

        $this->actingAs($admin)->get(route('admin.registrations.show', $r))->assertOk()
            ->assertSee('Verificación automática')->assertSee('No repetido')->assertSee('Monto mínimo')->assertSee('Imagen legible')
            ->assertSee('Aprobar')->assertSee('Rechazar')->assertSee('Pedir corrección');
    }

    public function test_list_filters_by_event_status_and_search(): void
    {
        $a = $this->pending();
        $b = $this->pending();
        $a->update(['name' => 'Zulema Unica']);
        $b->update(['status' => S::Rechazado, 'name' => 'Otra Persona']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.registrations.index', ['q' => 'zulema']))->assertSee('Zulema Unica')->assertDontSee('Otra Persona');
        $this->actingAs($admin)->get(route('admin.registrations.index', ['status' => 'RECHAZADO']))->assertSee('Otra Persona')->assertDontSee('Zulema Unica');
        $this->actingAs($admin)->get(route('admin.registrations.index', ['event' => $a->event_id]))->assertSee('Zulema Unica')->assertDontSee('Otra Persona');
    }

    public function test_approve_uses_a_spot_and_emails_instructions_and_show(): void
    {
        Mail::fake();
        $r = $this->pending(10, ['venue' => 'Salón Ejemplo', 'show_description' => 'Show de ejemplo con maquillaje en vivo', 'how_to_enter' => 'Muestra tu correo']);

        $this->act($r, 'aprobar')->assertRedirect(route('admin.registrations.show', $r));

        $r->refresh();
        $this->assertSame(S::Aprobado, $r->status);
        $this->assertNotNull($r->approved_at);
        $this->assertSame(1, $r->eventClass->approvedCount());
        $this->assertSame('aprobar', $r->histories->last()->action);
        $this->assertNotNull($r->histories->last()->user_id, 'queda quién lo aprobó');

        Mail::assertQueued(RegistrationNotification::class, function ($m) use ($r) {
            if ($m->type !== 'approved') {
                return false;
            }
            $html = $m->render();
            foreach (['Salón Ejemplo', 'Show de ejemplo con maquillaje en vivo', 'Muestra tu correo', 'Clase 1', $r->statusUrl()] as $needle) {
                $this->assertStringContainsString($needle, $html);
            }
            // Lo no configurado queda marcado
            $this->assertStringContainsString('[por definir]', $html);

            return true;
        });
    }

    public function test_request_correction_requires_reason_and_emails_unique_link(): void
    {
        Mail::fake();
        $r = $this->pending();

        $this->act($r, 'corregir', ['reason' => ''])->assertSessionHas('error');
        $this->assertSame(S::EnRevision, $r->fresh()->status);

        $this->act($r, 'corregir', ['reason' => 'La foto salió borrosa'])->assertSessionHas('status');
        $r->refresh();
        $this->assertSame(S::FaltaInformacion, $r->status);
        $this->assertSame('La foto salió borrosa', $r->status_reason);
        $this->assertNotNull($r->resubmit_token);

        Mail::assertQueued(RegistrationNotification::class, function ($m) use ($r) {
            $html = $m->render();

            return $m->type === 'needs_info' && str_contains($html, 'La foto salió borrosa') && str_contains($html, route('resubmit.show', $r->resubmit_token));
        });
    }

    public function test_reject_requires_reason_and_emails_it(): void
    {
        Mail::fake();
        $r = $this->pending();

        $this->act($r, 'rechazar', ['reason' => '  '])->assertSessionHas('error');
        $this->assertSame(S::EnRevision, $r->fresh()->status);

        $this->act($r, 'rechazar', ['reason' => 'Ticket repetido']);
        $this->assertSame(S::Rechazado, $r->fresh()->status);
        Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'rejected' && str_contains($m->render(), 'Ticket repetido'));
    }

    public function test_waitlist_only_when_class_is_full_and_emails(): void
    {
        Mail::fake();
        $r = $this->pending(1);

        $this->act($r, 'espera')->assertSessionHas('error'); // aún hay cupo
        $this->assertSame(S::EnRevision, $r->fresh()->status);

        Registration::factory()->create(['event_id' => $r->event_id, 'event_class_id' => $r->event_class_id, 'status' => S::Aprobado]);
        $this->act($r, 'aprobar')->assertSessionHas('error'); // ya no hay cupo
        $this->assertSame(S::EnRevision, $r->fresh()->status);

        $this->act($r, 'espera')->assertSessionHas('status');
        $this->assertSame(S::ListaDeEspera, $r->fresh()->status);
        $this->assertNotNull($r->fresh()->waitlisted_at);
        Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'waitlist');
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $r = $this->pending();
        $r->update(['status' => S::Rechazado]);
        $this->act($r, 'aprobar')->assertSessionHas('error');
        $this->assertSame(S::Rechazado, $r->fresh()->status);
    }

    public function test_nothing_is_ever_approved_without_the_admin(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent();
        $this->post(route('register.store', $event->token), $this->payload($class))->assertSessionHasNoErrors();

        $this->assertSame(S::EnRevision, Registration::first()->status, 'aunque todos los filtros pasen, queda en revisión');
        Mail::assertNotQueued(RegistrationNotification::class, fn ($m) => $m->type === 'approved');
    }

    public function test_export_only_approved_as_csv_without_formula_injection(): void
    {
        $ok = $this->pending();
        $ok->update(['status' => S::Aprobado, 'approved_at' => now(), 'name' => '=HYPERLINK("x")']);
        $other = $this->pending();
        $other->update(['name' => 'No Aprobado Persona']);

        $res = $this->actingAs($this->admin())->get(route('admin.registrations.export'));
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('No Aprobado Persona', $csv);
        $this->assertStringContainsString('Correo', $csv);
    }

    public function test_reverify_reruns_filters(): void
    {
        $r = $this->pending();
        $r->submission->update(['checks' => null]);
        $this->actingAs($this->admin())->post(route('admin.registrations.reverify', $r))->assertSessionHas('status');
        $this->assertCount(6, $r->submission->fresh()->checks);
    }
}
