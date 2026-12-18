<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus as S;
use App\Mail\RegistrationNotification;
use App\Models\Registration;
use App\Services\ReviewService;
use App\Services\TicketIngestor;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WaitlistAndResubmitTest extends TestCase
{
    private function reg($event, $class, S $status, array $attrs = []): Registration
    {
        $r = Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id, 'status' => $status] + $attrs);
        app(TicketIngestor::class)->ingest($r, ['folio' => 'F'.$r->id, 'store' => 'T', 'purchase_date' => now()->subDay()->toDateString(), 'total' => 1500], $this->upload(['seed' => 300 + $r->id]));

        return $r;
    }

    public function test_fill_class_then_next_goes_to_waitlist_and_cancel_promotes_first_in_line_with_email(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent(2);
        $admin = $this->admin();
        $review = app(ReviewService::class);

        $a = $this->reg($event, $class, S::EnRevision);
        $b = $this->reg($event, $class, S::EnRevision);
        $c = $this->reg($event, $class, S::EnRevision);
        $d = $this->reg($event, $class, S::EnRevision);

        $review->approve($a, $admin);
        $review->approve($b, $admin);
        $this->assertTrue($class->fresh()->isFull());

        $this->expectExceptionMessageMatches('/no tiene cupo/');
        try {
            $review->approve($c, $admin);
        } finally {
            $this->assertSame(S::EnRevision, $c->fresh()->status);
            $review->waitlist($c, $admin);
            sleep(1); // distinto waitlisted_at
            $review->waitlist($d, $admin);
            $this->assertSame([S::ListaDeEspera, S::ListaDeEspera], [$c->fresh()->status, $d->fresh()->status]);

            // Se libera un lugar: cancela A => pasa C (el primero), no D
            Mail::fake();
            $review->cancel($a, $admin, 'No podrá asistir');
            $this->assertSame(S::Cancelado, $a->fresh()->status);
            $this->assertSame(S::Aprobado, $c->fresh()->status, 'el primero de la lista pasa automáticamente');
            $this->assertSame(S::ListaDeEspera, $d->fresh()->status);
            $this->assertSame('promocion_automatica', $c->fresh()->histories->last()->action);

            Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'promoted' && $m->registration->is($c) && str_contains($m->render(), 'Clase 1'));
            Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'cancelled' && $m->registration->is($a));
            Mail::assertNotQueued(RegistrationNotification::class, fn ($m) => $m->registration->is($d));
        }
    }

    public function test_raising_capacity_promotes_waitlist_in_order(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent(1);
        $this->reg($event, $class, S::Aprobado);
        $w1 = $this->reg($event, $class, S::ListaDeEspera, ['waitlisted_at' => now()->subMinutes(5)]);
        $w2 = $this->reg($event, $class, S::ListaDeEspera, ['waitlisted_at' => now()->subMinutes(3)]);
        $w3 = $this->reg($event, $class, S::ListaDeEspera, ['waitlisted_at' => now()->subMinutes(1)]);

        $this->actingAs($this->admin())->put(route('admin.events.update', $event), [
            'name' => $event->name, 'min_amount' => 1200, 'is_active' => 1,
            'classes' => [['id' => $class->id, 'name' => 'Clase 1', 'capacity' => 3]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(S::Aprobado, $w1->fresh()->status);
        $this->assertSame(S::Aprobado, $w2->fresh()->status);
        $this->assertSame(S::ListaDeEspera, $w3->fresh()->status);
        Mail::assertQueued(RegistrationNotification::class, 2);
    }

    public function test_scheduled_command_promotes_if_a_spot_is_free(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent(1);
        $w = $this->reg($event, $class, S::ListaDeEspera, ['waitlisted_at' => now()]);

        $this->artisan('lullage:promover-lista')->assertSuccessful();

        $this->assertSame(S::Aprobado, $w->fresh()->status);
    }

    public function test_waitlist_never_exceeds_capacity_under_repeated_promotion(): void
    {
        Mail::fake();
        [$event, $class] = $this->makeEvent(2);
        foreach (range(1, 5) as $i) {
            $this->reg($event, $class, S::ListaDeEspera, ['waitlisted_at' => now()->subMinutes(10 - $i)]);
        }
        $review = app(ReviewService::class);
        $review->promoteWaitlist($class);
        $review->promoteWaitlist($class);

        $this->assertSame(2, $class->fresh()->approvedCount());
    }

    // ----- Reenvíos -----

    private function needsInfo(int $count = 0, array $eventAttrs = []): Registration
    {
        [$event, $class] = $this->makeEvent(10, $eventAttrs);
        $r = $this->reg($event, $class, S::EnRevision, ['resubmit_count' => $count]);
        app(ReviewService::class)->requestCorrection($r, $this->admin(), 'Foto borrosa');

        return $r->fresh();
    }

    public function test_resubmit_returns_to_review_counts_and_invalidates_link(): void
    {
        Mail::fake();
        $r = $this->needsInfo();
        $token = $r->resubmit_token;

        $this->get(route('resubmit.show', $token))->assertOk()->assertSee('Foto borrosa');
        $this->post(route('resubmit.store', $token), [
            'folio' => 'NUEVO-1', 'store' => 'Tienda', 'purchase_date' => now()->subDay()->toDateString(), 'total' => '1700',
            'form_token' => \App\Support\AntiSpam::token(), 'ticket' => $this->upload(['seed' => 999]),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $r->refresh();
        $this->assertSame(S::EnRevision, $r->status);
        $this->assertSame(1, $r->resubmit_count);
        $this->assertNull($r->resubmit_token);
        $this->assertSame(2, $r->submissions()->count(), 'conserva el envío anterior');
        $this->assertSame('NUEVO-1', $r->submission->folio);
        Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'correction_received');

        $this->get(route('resubmit.show', $token))->assertNotFound(); // liga de un solo uso
    }

    public function test_resubmit_without_new_photo_reuses_previous_one(): void
    {
        $r = $this->needsInfo();
        $old = $r->submission->path;
        $this->post(route('resubmit.store', $r->resubmit_token), [
            'folio' => 'CORREGIDO', 'store' => 'Tienda', 'purchase_date' => now()->subDay()->toDateString(), 'total' => '1700',
            'form_token' => \App\Support\AntiSpam::token(),
        ])->assertSessionHasNoErrors();

        $this->assertSame($old, $r->fresh()->submission->path);
        $this->assertSame('CORREGIDO', $r->fresh()->submission->folio);
    }

    public function test_max_two_resubmits_then_admin_cannot_request_more(): void
    {
        Mail::fake();
        $r = $this->needsInfo();
        $admin = $this->admin();
        $review = app(ReviewService::class);
        $send = fn (Registration $r, int $n) => $this->post(route('resubmit.store', $r->resubmit_token), [
            'folio' => "R$n", 'store' => 'T', 'purchase_date' => now()->subDay()->toDateString(), 'total' => '1700',
            'form_token' => \App\Support\AntiSpam::token(), 'ticket' => $this->upload(['seed' => 700 + $n]),
        ])->assertSessionHasNoErrors();

        $send($r, 1);
        $review->requestCorrection($r->fresh(), $admin, 'Otra vez');
        $send($r->fresh(), 2);

        $r->refresh();
        $this->assertSame(2, $r->resubmit_count);
        $this->expectExceptionMessageMatches('/ya usó sus 2 reenvíos/');
        $review->requestCorrection($r, $admin, 'Y otra más');
    }

    public function test_cannot_resubmit_after_event_deadline_or_link_expiry(): void
    {
        $r = $this->needsInfo();
        $r->event->update(['resubmit_deadline' => now()->subMinute()]);
        $this->get(route('resubmit.show', $r->resubmit_token))->assertStatus(410);
        $this->post(route('resubmit.store', $r->resubmit_token), [
            'folio' => 'x', 'store' => 'T', 'purchase_date' => now()->subDay()->toDateString(), 'total' => '1700', 'form_token' => \App\Support\AntiSpam::token(),
        ])->assertSessionHasErrors('ticket');

        $r2 = $this->needsInfo();
        $r2->update(['resubmit_expires_at' => now()->subMinute()]);
        $this->get(route('resubmit.show', $r2->resubmit_token))->assertStatus(410);
    }

    public function test_admin_cannot_request_correction_after_deadline(): void
    {
        [$event, $class] = $this->makeEvent(10, ['resubmit_deadline' => now()->subDay()]);
        $r = $this->reg($event, $class, S::EnRevision);
        $this->expectExceptionMessageMatches('/fecha límite/');
        app(ReviewService::class)->requestCorrection($r, $this->admin(), 'Foto borrosa');
    }

    public function test_correction_link_never_outlives_event_deadline(): void
    {
        $deadline = now()->addDays(2)->startOfMinute();
        $r = $this->needsInfo(0, ['resubmit_deadline' => $deadline]);
        $this->assertTrue($r->resubmit_expires_at->equalTo($deadline));
    }

    public function test_expiry_command_rejects_overdue_and_emails(): void
    {
        $overdue = $this->needsInfo();
        $overdue->update(['resubmit_expires_at' => now()->subHour()]);
        $valid = $this->needsInfo();
        Mail::fake();

        $this->artisan('lullage:expirar-reenvios')->assertSuccessful();

        $this->assertSame(S::Rechazado, $overdue->fresh()->status);
        $this->assertStringContainsString('Venció el plazo', $overdue->fresh()->status_reason);
        $this->assertSame(S::FaltaInformacion, $valid->fresh()->status);
        Mail::assertQueued(RegistrationNotification::class, fn ($m) => $m->type === 'rejected' && $m->registration->is($overdue));
        Mail::assertQueuedCount(1);
    }
}
