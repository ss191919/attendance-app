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
        return [
            'attendance_correction_request_id' => AttendanceCorrectionRequest::factory(),
            'break_start_at' => '2026-10-01 12:00:00',
            'break_end_at' => '2026-10-01 13:00:00',
        ];
    }
}
