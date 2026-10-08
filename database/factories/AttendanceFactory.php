<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        $workDate = fake()->dateTimeBetween('-1 month', 'now')
            ->format('Y-m-d');

        return [
            'user_id' => User::factory(),
            'work_date' => $workDate,
            'clock_in_at' => $workDate.' 09:00:00',
            'clock_out_at' => $workDate.' 18:00:00',
            'note' => null,
        ];
    }

    public function forWorkDate(string $workDate): static
    {
        return $this->state(fn (array $attributes) => [
            'work_date' => $workDate,
            'clock_in_at' => $workDate.' 09:00:00',
            'clock_out_at' => $workDate.' 18:00:00',
        ]);
    }
}
