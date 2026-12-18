<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventClass extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function approvedCount(): int
    {
        return $this->registrations()->where('status', RegistrationStatus::Aprobado)->count();
    }

    public function freeSpots(): int
    {
        return max(0, $this->capacity - $this->approvedCount());
    }

    public function isFull(): bool
    {
        return $this->freeSpots() <= 0;
    }
}
