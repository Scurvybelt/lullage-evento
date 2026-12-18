<?php

namespace Database\Seeders;

use App\Enums\RegistrationStatus as S;
use App\Models\Event;
use App\Models\Registration;
use App\Models\ValidFolio;
use App\Services\StatusTransitioner;
use App\Services\TicketIngestor;
use App\Services\Verification\TicketVerifier;
use Database\Factories\TicketImageFactory as Img;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Datos de EJEMPLO (no son datos reales de Lullage): un evento con registros en cada estado.
 * No envía correos.
 */
class DemoSeeder extends Seeder
{
    public function run(TicketIngestor $ingestor, TicketVerifier $verifier, StatusTransitioner $tr): void
    {
        $event = Event::create([
            'name' => 'Evento Lullage (EJEMPLO)',
            'token' => 'demo-evento-lullage-ejemplo',
            'starts_at' => now()->addDays(30)->setTime(17, 0),
            'venue' => '[por definir] — sede de ejemplo',
            'min_amount' => 1200,
            'resubmit_deadline' => now()->addDays(20)->setTime(23, 59),
            'arrival_time' => '[por definir] — ejemplo: llegar 30 minutos antes',
            'how_to_enter' => '[por definir] — ejemplo: presenta tu correo de confirmación en la entrada.',
            'show_description' => '[por definir] — texto de ejemplo sobre cómo será el show.',
            'program' => "[por definir] — ejemplo:\n17:00 Bienvenida\n17:30 Clase\n18:30 Show y sorteo",
            'what_to_bring' => '[por definir] — ejemplo: identificación y ganas de aprender.',
            'instructions' => '[por definir] — instrucciones generales de ejemplo.',
        ]);
        $a = $event->classes()->create(['name' => 'Clase 1 — ejemplo', 'schedule' => '[por definir] 17:30', 'capacity' => 10, 'description' => 'Clase de ejemplo.']);
        $b = $event->classes()->create(['name' => 'Clase 2 — ejemplo (cupo chico)', 'schedule' => '[por definir] 19:00', 'capacity' => 2, 'description' => 'Clase de ejemplo con cupo pequeño para probar la lista de espera.']);

        ValidFolio::insert([
            ['event_id' => $event->id, 'folio_normalized' => 'A100001', 'total' => 1500, 'created_at' => now(), 'updated_at' => now()],
            ['event_id' => $event->id, 'folio_normalized' => 'A100002', 'total' => 1800, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $n = 0;
        $make = function (array $p) use ($event, $ingestor, $verifier, $tr, &$n) {
            $n++;
            $seed = $p['seed'] ?? $n;
            $folio = $p['folio'] ?? sprintf('A-1000%02d', $n);
            $total = $p['total'] ?? 1500;
            $bytes = $p['bytes'] ?? Img::make(['seed' => $seed, 'folio' => $folio, 'total' => $total, 'blur' => $p['blur'] ?? false]);
            $tmp = tempnam(sys_get_temp_dir(), 'seed');
            file_put_contents($tmp, $bytes);

            $r = Registration::create([
                'event_id' => $event->id, 'event_class_id' => $p['class']->id,
                'name' => $p['name'], 'email' => Str::slug($p['name']).'@example.com', 'phone' => '5500000'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
                'status' => S::Enviado, 'consent_at' => now(), 'access_expires_at' => now()->addDays(90),
            ]);
            $tr->transition($r, S::Enviado, 'registro');
            if (! ($p['no_ticket'] ?? false)) {
                $s = $ingestor->ingest($r, [
                    'folio' => $folio, 'store' => 'Tienda ejemplo Centro', 'purchase_date' => now()->subDays(3)->toDateString(), 'total' => $total,
                ], new UploadedFile($tmp, 'ticket.jpg', 'image/jpeg', null, true));
                $verifier->verify($s);
            }
            @unlink($tmp);
            $attrs = match ($p['status']) {
                S::Aprobado => ['approved_at' => now()],
                S::ListaDeEspera => ['waitlisted_at' => now()->subMinutes(10 - $n)],
                S::FaltaInformacion => ['resubmit_token' => Str::random(48), 'resubmit_expires_at' => now()->addDays(7)],
                default => [],
            };
            if ($p['status'] !== S::Enviado) {
                $tr->transition($r, $p['status'], 'ejemplo', null, $p['reason'] ?? null, $attrs, 'Datos de ejemplo');
            }

            return $r;
        };

        $make(['name' => 'Ana Ejemplo', 'class' => $a, 'status' => S::EnRevision, 'folio' => 'A-100001', 'total' => 1500]);
        $make(['name' => 'Beatriz Ejemplo', 'class' => $a, 'status' => S::EnRevision, 'total' => 900, 'blur' => true]);
        $original = $make(['name' => 'Carla Ejemplo', 'class' => $a, 'status' => S::Aprobado, 'seed' => 77, 'folio' => 'A-100077', 'total' => 2100]);
        // Duplicado: misma foto de Carla recomprimida
        $make(['name' => 'Diana Ejemplo', 'class' => $a, 'status' => S::EnRevision, 'folio' => 'A-100099',
            'bytes' => Img::recompress(Img::make(['seed' => 77, 'folio' => 'A-100077', 'total' => 2100]), 55, 0.8)]);
        $make(['name' => 'Elena Ejemplo', 'class' => $a, 'status' => S::Aprobado, 'total' => 1700]);
        $make(['name' => 'Fernanda Ejemplo', 'class' => $a, 'status' => S::FaltaInformacion, 'blur' => true, 'reason' => 'La foto salió borrosa; vuelve a tomarla con buena luz.']);
        $make(['name' => 'Gabriela Ejemplo', 'class' => $b, 'status' => S::Aprobado, 'total' => 1300]);
        $make(['name' => 'Helena Ejemplo', 'class' => $b, 'status' => S::Aprobado, 'total' => 1400]);
        $make(['name' => 'Irene Ejemplo', 'class' => $b, 'status' => S::ListaDeEspera, 'total' => 1600]);
        $make(['name' => 'Julia Ejemplo', 'class' => $a, 'status' => S::Rechazado, 'total' => 400, 'reason' => 'El total del ticket está por debajo del mínimo.']);
        $make(['name' => 'Karla Ejemplo', 'class' => $a, 'status' => S::Cancelado, 'total' => 1250, 'reason' => 'Canceló su asistencia.']);
        $make(['name' => 'Laura Ejemplo', 'class' => $a, 'status' => S::Enviado, 'no_ticket' => true]);
    }
}
