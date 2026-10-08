<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\BreakTime;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreakTime>
 */
class BreakTimeFactory extends Factory
{
    public function definition(): array
    {
        $workDate = now()->format('Y-m-d');

        return [
            'attendance_id' => Attendance::factory()
                ->forWorkDate($workDate),
            'break_start_at' => $workDate.' 12:00:00',
            'break_end_at' => $workDate.' 13:00:00',
        ];
    }
}
