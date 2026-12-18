<?php

namespace Tests\Unit;

use App\Enums\CheckStatus;
use App\Models\Registration;
use App\Models\TicketSubmission;
use App\Models\ValidFolio;
use App\Services\TicketIngestor;
use App\Services\Verification\Checks\CoherenceCheck;
use App\Services\Verification\Checks\DuplicateCheck;
use App\Services\Verification\Checks\LegibilityCheck;
use App\Services\Verification\Checks\MetadataCheck;
use App\Services\Verification\Checks\MinAmountCheck;
use App\Services\Verification\Checks\SalesCheck;
use App\Services\Verification\CsvSalesLookup;
use App\Services\Verification\NullSalesLookup;
use App\Services\Verification\NullTicketReader;
use App\Services\Verification\TicketReader;
use App\Services\Verification\TicketVerifier;
use Database\Factories\TicketImageFactory as Img;
use Tests\TestCase;

class VerificationChecksTest extends TestCase
{
    private function ingest(Registration $r, array $img = [], array $fields = [], ?string $bytes = null): TicketSubmission
    {
        return app(TicketIngestor::class)->ingest($r, $fields + [
            'folio' => 'A-'.random_int(1000, 999999), 'store' => 'Tienda Centro',
            'purchase_date' => now()->subDay()->toDateString(), 'total' => 1500,
        ], $bytes !== null ? $this->uploadBytes($bytes) : $this->upload($img));
    }

    private function reg(array $eventAttrs = []): Registration
    {
        [$event, $class] = $this->makeEvent(10, $eventAttrs);

        return Registration::factory()->create(['event_id' => $event->id, 'event_class_id' => $class->id]);
    }

    private function runCheck(string $check, TicketSubmission $s): CheckStatus
    {
        return app($check)->run($s->fresh('registration.event'))->status;
    }

    public function test_min_amount(): void
    {
        $r = $this->reg();
        $ok = $this->ingest($r, ['seed' => 1], ['total' => 1200, 'folio' => 'X1']);
        $low = $this->ingest($r, ['seed' => 2], ['total' => 1199.99, 'folio' => 'X2']);

        $this->assertSame(CheckStatus::Pass, $this->runCheck(MinAmountCheck::class, $ok), 'igual al mínimo pasa');
        $this->assertSame(CheckStatus::Fail, $this->runCheck(MinAmountCheck::class, $low));
    }

    public function test_legibility_sharp_blurred_and_small(): void
    {
        $r = $this->reg();
        $sharp = $this->ingest($r, ['seed' => 3]);
        $blurred = $this->ingest($r, ['seed' => 4, 'blur' => true]);
        $tiny = $this->ingest($r, [], [], Img::recompress(Img::make(['seed' => 5]), 80, 0.3));

        $this->assertSame(CheckStatus::Pass, $this->runCheck(LegibilityCheck::class, $sharp));
        $this->assertSame(CheckStatus::Fail, $this->runCheck(LegibilityCheck::class, $blurred));
        $this->assertSame(CheckStatus::Fail, $this->runCheck(LegibilityCheck::class, $tiny), 'resolución baja');
    }

    public function test_duplicate_same_file_recompressed_cropped_and_folio(): void
    {
        $original = Img::make(['seed' => 10, 'folio' => 'ORIG-1', 'total' => 1800]);
        $a = Registration::factory()->create(['event_id' => ($ev = $this->makeEvent())[0]->id, 'event_class_id' => $ev[1]->id]);
        $first = $this->ingest($a, [], ['folio' => 'ORIG-1', 'store' => 'Tienda Centro', 'purchase_date' => '2026-01-10'], $original);
        $this->assertSame(CheckStatus::Pass, $this->runCheck(DuplicateCheck::class, $first), 'el primero no es duplicado');

        $make = fn () => Registration::factory()->create(['event_id' => $ev[0]->id, 'event_class_id' => $ev[1]->id]);

        // Mismo archivo
        $same = $this->ingest($make(), [], ['folio' => 'OTRO-1'], $original);
        $res = app(DuplicateCheck::class)->run($same->fresh());
        $this->assertSame(CheckStatus::Fail, $res->status);
        $this->assertSame($a->id, $res->relatedRegistrationId, 'enlaza al registro original');

        // Misma foto recomprimida (otro sha256)
        $recomp = $this->ingest($make(), [], ['folio' => 'OTRO-2'], Img::recompress($original, 50, 0.6));
        $this->assertNotSame($first->sha256, $recomp->sha256);
        $this->assertSame(CheckStatus::Fail, $this->runCheck(DuplicateCheck::class, $recomp));

        // Versión recortada
        $cropped = $this->ingest($make(), [], ['folio' => 'OTRO-3'], Img::crop($original, 0.06));
        $this->assertSame(CheckStatus::Fail, $this->runCheck(DuplicateCheck::class, $cropped));

        // Mismo folio + tienda + fecha con otra foto, aunque cambien mayúsculas/guiones
        $sameTicket = $this->ingest($make(), ['seed' => 99], ['folio' => 'orig 1', 'store' => '  TIENDA   centro ', 'purchase_date' => '2026-01-10']);
        $this->assertSame(CheckStatus::Fail, $this->runCheck(DuplicateCheck::class, $sameTicket));

        // Un ticket realmente distinto pasa
        $different = $this->ingest($make(), ['seed' => 55, 'folio' => 'Z-9'], ['folio' => 'Z-9']);
        $this->assertSame(CheckStatus::Pass, $this->runCheck(DuplicateCheck::class, $different));
    }

    public function test_resending_same_file_by_same_person_is_review_not_fail(): void
    {
        $r = $this->reg();
        $bytes = Img::make(['seed' => 21]);
        $this->ingest($r, [], ['folio' => 'R-1'], $bytes);
        $again = $this->ingest($r, [], ['folio' => 'R-1b'], $bytes);

        $this->assertSame(CheckStatus::Review, $this->runCheck(DuplicateCheck::class, $again));
    }

    public function test_metadata_flags_editing_software_and_incoherent_dates(): void
    {
        $r = $this->reg();
        $s = $this->ingest($r, ['seed' => 30]);
        $check = new MetadataCheck;

        $s->exif = ['has_exif' => false];
        $this->assertSame(CheckStatus::Skipped, $check->run($s)->status);

        $s->exif = ['has_exif' => true, 'software' => 'Adobe Photoshop 25.0', 'datetime_original' => now()->subDay()->format('Y-m-d H:i:s')];
        $this->assertSame(CheckStatus::Review, $check->run($s)->status);

        $s->exif = ['has_exif' => true, 'software' => 'Android', 'datetime_original' => now()->addDays(10)->format('Y-m-d H:i:s')];
        $this->assertSame(CheckStatus::Review, $check->run($s)->status, 'fecha futura');

        $s->exif = ['has_exif' => true, 'datetime_original' => $s->purchase_date->copy()->subDays(5)->format('Y-m-d H:i:s')];
        $this->assertSame(CheckStatus::Review, $check->run($s)->status, 'foto anterior a la compra');

        $s->exif = ['has_exif' => true, 'software' => 'Android', 'model' => 'Pixel', 'datetime_original' => now()->subHours(3)->format('Y-m-d H:i:s')];
        $this->assertSame(CheckStatus::Pass, $check->run($s)->status);
    }

    public function test_coherence_is_skipped_without_reader_and_review_on_mismatch(): void
    {
        $r = $this->reg();
        $s = $this->ingest($r, ['seed' => 31], ['folio' => 'A-777', 'total' => 1500]);

        $this->assertSame(CheckStatus::Skipped, (new CoherenceCheck(new NullTicketReader))->run($s)->status);

        $reader = fn (string $text) => new class($text) implements TicketReader
        {
            public function __construct(private string $t) {}

            public function read(TicketSubmission $s): ?string
            {
                return $this->t;
            }
        };
        $this->assertSame(CheckStatus::Pass, (new CoherenceCheck($reader("FOLIO: A-777\nTOTAL $1,500.00")))->run($s)->status);
        $this->assertSame(CheckStatus::Review, (new CoherenceCheck($reader("FOLIO: A-778\nTOTAL 1,500.00")))->run($s)->status, 'folio distinto');
        $this->assertSame(CheckStatus::Review, (new CoherenceCheck($reader("FOLIO: A-777\nTOTAL 900.00")))->run($s)->status, 'total distinto');
    }

    public function test_sales_lookup_is_skipped_until_a_csv_is_loaded(): void
    {
        $r = $this->reg();
        $s = $this->ingest($r, ['seed' => 32], ['folio' => 'V-1', 'total' => 1500]);
        $check = new SalesCheck(new CsvSalesLookup);

        $this->assertSame(CheckStatus::Skipped, $check->run($s)->status);
        $this->assertSame(CheckStatus::Skipped, (new SalesCheck(new NullSalesLookup))->run($s)->status);

        ValidFolio::create(['event_id' => $r->event_id, 'folio_normalized' => 'V1', 'total' => 1500]);
        $this->assertSame(CheckStatus::Pass, $check->run($s)->status);

        $s->folio_normalized = 'NOEXISTE';
        $this->assertSame(CheckStatus::Fail, $check->run($s)->status);

        $s->folio_normalized = 'V1';
        $s->total = 1700;
        $this->assertSame(CheckStatus::Review, $check->run($s)->status, 'total distinto a ventas');
    }

    public function test_verifier_runs_all_six_filters_and_never_changes_status(): void
    {
        $r = $this->reg();
        $before = $r->status;
        $s = $this->ingest($r, ['seed' => 40]);

        $results = app(TicketVerifier::class)->verify($s);

        $this->assertSame(['duplicate', 'min_amount', 'legibility', 'coherence', 'metadata', 'sales'], array_column($results, 'key'));
        $this->assertEquals($results, $s->fresh()->checks);
        $this->assertSame($before, $r->fresh()->status, 'los filtros solo informan');
    }
}
