<?php

namespace Database\Factories;

use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakCorrectionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreakCorrectionRequest>
 */
class BreakCorrectionRequestFactory extends Factory
{
    public function definition(): array
    {
        $workDate = now()->format('Y-m-d');

        return [
            'attendance_correction_request_id' => AttendanceCorrectionRequest::factory(),
            'break_start_at' => $workDate.' 12:00:00',
            'break_end_at' => $workDate.' 13:00:00',
        ];
    }
}
