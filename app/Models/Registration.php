<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Registration extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'access_expires_at' => 'datetime',
            'resubmit_expires_at' => 'datetime',
            'consent_at' => 'datetime',
            'waitlisted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Registration $r) {
            $r->access_token ??= Str::random(48);
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function eventClass(): BelongsTo
    {
        return $this->belongsTo(EventClass::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TicketSubmission::class)->orderBy('id');
    }

    public function submission(): HasOne
    {
        return $this->hasOne(TicketSubmission::class)->latestOfMany();
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RegistrationHistory::class)->orderBy('id');
    }

    public function statusUrl(): string
    {
        return route('status.show', $this->access_token);
    }

    public function resubmitUrl(): ?string
    {
        return $this->resubmit_token ? route('resubmit.show', $this->resubmit_token) : null;
    }

    public function canResubmit(): bool
    {
        return $this->status === RegistrationStatus::FaltaInformacion
            && $this->resubmit_token !== null
            && $this->resubmit_count < config('tickets.max_resubmits')
            && ($this->resubmit_expires_at === null || $this->resubmit_expires_at->isFuture())
            && ! $this->event->resubmitDeadlinePassed();
    }

    public function resubmitsLeft(): int
    {
        return max(0, config('tickets.max_resubmits') - $this->resubmit_count);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [RegistrationStatus::Rechazado->value, RegistrationStatus::Cancelado->value]);
    }
}
