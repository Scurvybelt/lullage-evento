<?php

namespace App\Services\Verification;

use App\Models\TicketSubmission;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/** Se activa con TICKET_READER=tesseract si el servidor tiene Tesseract instalado. */
class TesseractTicketReader implements TicketReader
{
    public function __construct(private string $binary = 'tesseract') {}

    public function read(TicketSubmission $submission): ?string
    {
        $disk = Storage::disk(config('tickets.disk'));
        if (! $disk->exists($submission->path)) {
            return null;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'tkt').'.jpg';
        try {
            file_put_contents($tmp, $disk->get($submission->path));
            $process = new Process([$this->binary, $tmp, 'stdout', '-l', 'spa+eng', '--psm', '6']);
            $process->setTimeout(20);
            $process->run();

            return $process->isSuccessful() ? $process->getOutput() : null;
        } catch (\Throwable) {
            return null;
        } finally {
            @unlink($tmp);
        }
    }
}
