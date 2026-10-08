<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceCorrectionRequest>
 */
class AttendanceCorrectionRequestFactory extends Factory
{
    public function definition(): array
    {
        $workDate = now()->format('Y-m-d');

        return [
            'attendance_id' => Attendance::factory()
                ->forWorkDate($workDate),
            'requested_clock_in_at' => $workDate.' 09:00:00',
            'requested_clock_out_at' => $workDate.' 18:00:00',
            'note' => '勤怠時間の修正を申請します。',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);
    }
}
