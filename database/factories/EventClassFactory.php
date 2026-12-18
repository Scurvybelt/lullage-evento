<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EventClass> */
class EventClassFactory extends Factory
{
    protected $model = EventClass::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => 'Clase de ejemplo',
            'schedule' => '[por definir]',
            'capacity' => 10,
        ];
    }
}
