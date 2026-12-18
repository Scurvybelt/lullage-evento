<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketSubmission extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'total' => 'decimal:2',
            'blur_score' => 'float',
            'exif' => 'array',
            'checks' => 'array',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** Normaliza folio: mayúsculas y solo letras/números. */
    public static function normalizeFolio(string $folio): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $folio));
    }

    public static function normalizeStore(string $store): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $store)));
    }

    /** Peor estado entre los filtros, útil para resumen. */
    public function worstCheck(): ?string
    {
        $order = ['fail' => 3, 'review' => 2, 'pass' => 1, 'skipped' => 0];
        $worst = null;
        foreach ($this->checks ?? [] as $c) {
            if ($worst === null || $order[$c['status']] > $order[$worst]) {
                $worst = $c['status'];
            }
        }

        return $worst;
    }
}
