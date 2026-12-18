<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'resubmit_deadline' => 'datetime',
            'min_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            $event->token ??= Str::random(32);
        });
    }

    public function classes(): HasMany
    {
        return $this->hasMany(EventClass::class)->orderBy('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function validFolios(): HasMany
    {
        return $this->hasMany(ValidFolio::class);
    }

    public function publicUrl(): string
    {
        return route('register.show', $this->token);
    }

    public function resubmitDeadlinePassed(): bool
    {
        return $this->resubmit_deadline !== null && $this->resubmit_deadline->isPast();
    }
}
