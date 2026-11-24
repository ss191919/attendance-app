<?php

namespace App\Services;

use App\Models\Attendance;

class AttendanceTimeService
{
    public function calculateBreakMinutes(Attendance $attendance): int
    {
        $breakMinutes = 0;

        foreach ($attendance->breakTimes as $breakTime) {
            if (! $breakTime->break_start_at || ! $breakTime->break_end_at) {
                continue;
            }

            $breakMinutes += $breakTime->break_start_at
                ->diffInMinutes($breakTime->break_end_at);
        }

        return $breakMinutes;
    }

    public function calculateWorkingMinutes(
        Attendance $attendance,
        int $breakMinutes
    ): ?int {
        if (! $attendance->clock_in_at || ! $attendance->clock_out_at) {
            return null;
        }

        return $attendance->clock_in_at
            ->diffInMinutes($attendance->clock_out_at)
            - $breakMinutes;
    }

    public function formatMinutes(int $minutes): string
    {
        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
