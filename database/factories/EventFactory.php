<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        return [
            'name' => 'Evento de ejemplo '.fake()->word(),
            'starts_at' => now()->addDays(30)->setTime(17, 0),
            'venue' => '[por definir]',
            'min_amount' => 1200,
            'resubmit_deadline' => now()->addDays(20),
            'is_active' => true,
        ];
    }
}
