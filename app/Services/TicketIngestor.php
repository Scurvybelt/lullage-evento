<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\TicketSubmission;
use App\Services\Images\ImageProcessor;
use App\Support\ExifSummary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recibe la foto, calcula huellas y métricas con el archivo original y guarda
 * una copia reducida y sin metadatos en el disco privado.
 */
class TicketIngestor
{
    public function __construct(private ImageProcessor $images) {}

    /**
     * @param  array{folio:string,store:string,purchase_date:string,total:float}  $fields
     */
    public function ingest(Registration $registration, array $fields, ?UploadedFile $file, ?TicketSubmission $previous = null): TicketSubmission
    {
        $base = [
            'registration_id' => $registration->id,
            'folio' => trim($fields['folio']),
            'folio_normalized' => TicketSubmission::normalizeFolio($fields['folio']),
            'store' => trim($fields['store']),
            'store_normalized' => TicketSubmission::normalizeStore($fields['store']),
            'purchase_date' => $fields['purchase_date'],
            'total' => $fields['total'],
        ];

        if ($file === null) {
            // Corrección de datos sin nueva foto: se reutiliza la imagen anterior.
            if (! $previous) {
                throw ValidationException::withMessages(['ticket' => 'Adjunta la foto de tu ticket.']);
            }

            return TicketSubmission::create($base + $previous->only([
                'path', 'sha256', 'phash', 'mime', 'file_size', 'width', 'height', 'blur_score', 'exif',
            ]));
        }

        $source = $file->getRealPath();
        $dims = $this->images->dimensions($source);
        if (! $dims || $dims['width'] * $dims['height'] > config('tickets.max_pixels')) {
            throw ValidationException::withMessages(['ticket' => 'No pudimos leer la imagen. Sube una foto JPG, PNG o WEBP del ticket.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($source);
        if (! in_array($mime, config('tickets.mimes'), true)) {
            throw ValidationException::withMessages(['ticket' => 'El archivo debe ser una imagen JPG, PNG o WEBP.']);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'tkt');
        try {
            $sha = hash_file('sha256', $source);
            $exif = ExifSummary::fromFile($source);
            $blur = $this->images->blurScore($source);
            $phash = $this->images->perceptualHash($source);
            $this->images->storeNormalized($source, $tmp, config('tickets.store_max_side'), config('tickets.store_quality'));

            $path = config('tickets.directory').'/'.now()->format('Y/m').'/'.Str::random(40).'.jpg';
            $stream = fopen($tmp, 'rb');
            Storage::disk(config('tickets.disk'))->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['ticket' => 'No pudimos procesar la imagen. Intenta con otra foto.']);
        } finally {
            @unlink($tmp);
        }

        return TicketSubmission::create($base + [
            'path' => $path,
            'sha256' => $sha,
            'phash' => $phash,
            'mime' => $mime,
            'file_size' => filesize($source),
            'width' => $dims['width'],
            'height' => $dims['height'],
            'blur_score' => $blur,
            'exif' => $exif,
        ]);
    }
}
