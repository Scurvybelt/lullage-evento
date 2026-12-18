<?php

namespace App\Providers;

use App\Services\Images\GdImageProcessor;
use App\Services\Images\ImageProcessor;
use App\Services\Verification\Checks\CoherenceCheck;
use App\Services\Verification\Checks\DuplicateCheck;
use App\Services\Verification\Checks\LegibilityCheck;
use App\Services\Verification\Checks\MetadataCheck;
use App\Services\Verification\Checks\MinAmountCheck;
use App\Services\Verification\Checks\SalesCheck;
use App\Services\Verification\CsvSalesLookup;
use App\Services\Verification\NullSalesLookup;
use App\Services\Verification\NullTicketReader;
use App\Services\Verification\SalesLookup;
use App\Services\Verification\TesseractTicketReader;
use App\Services\Verification\TicketReader;
use App\Services\Verification\TicketVerifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Procesamiento de imágenes: GD (disponible en casi todo hosting). Imagick podría añadirse aquí.
        $this->app->singleton(ImageProcessor::class, function () {
            if (extension_loaded('gd')) {
                return new GdImageProcessor;
            }
            throw new RuntimeException('Se requiere la extensión PHP GD para procesar imágenes.');
        });

        $this->app->bind(TicketReader::class, fn () => config('tickets.reader') === 'tesseract'
            ? new TesseractTicketReader(config('tickets.tesseract_path'))
            : new NullTicketReader);

        $this->app->bind(SalesLookup::class, fn () => config('tickets.sales_lookup') === 'csv'
            ? new CsvSalesLookup
            : new NullSalesLookup);

        $this->app->bind(TicketVerifier::class, fn ($app) => new TicketVerifier([
            $app->make(DuplicateCheck::class),
            $app->make(MinAmountCheck::class),
            $app->make(LegibilityCheck::class),
            $app->make(CoherenceCheck::class),
            $app->make(MetadataCheck::class),
            $app->make(SalesCheck::class),
        ]));
    }

    public function boot(): void
    {
        RateLimiter::for('registro', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('reenvio', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('estado', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by($r->ip().'|'.mb_strtolower((string) $r->input('email'))));
    }
}
