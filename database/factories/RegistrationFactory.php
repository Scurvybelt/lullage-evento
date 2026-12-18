<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventClass;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Registration> */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'event_class_id' => fn (array $a) => EventClass::factory()->create(['event_id' => $a['event_id']])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '55'.fake()->numerify('########'),
            'status' => RegistrationStatus::EnRevision,
            'consent_at' => now(),
            'access_expires_at' => now()->addDays(90),
        ];
    }

    public function status(RegistrationStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
