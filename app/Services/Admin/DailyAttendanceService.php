<?php

namespace App\Services\Admin;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Fluent;

class DailyAttendanceService
{
    public function getDailyAttendances(Carbon $date)
    {
        return Attendance::with(['user', 'breakTimes'])
            ->whereDate('work_date', $date->toDateString())
            ->orderBy('user_id')
            ->get();
    }

    public function formatAttendances($attendances)
    {
        return $attendances->map(function ($attendance) {
            $breakMinutes = 0;

            foreach ($attendance->breakTimes as $breakTime) {
                if ($breakTime->break_start_at && $breakTime->break_end_at) {
                    $breakMinutes += $breakTime->break_start_at
                        ->diffInMinutes($breakTime->break_end_at);
                }
            }

            $totalMinutes = null;

            if ($attendance->clock_in_at && $attendance->clock_out_at) {
                $totalMinutes = $attendance->clock_in_at
                    ->diffInMinutes($attendance->clock_out_at)
                    - $breakMinutes;
            }

            return new Fluent([
                'id' => $attendance->id,
                'user_id' => $attendance->user_id,
                'clock_in' => $attendance->clock_in_at?->format('H:i'),
                'clock_out' => $attendance->clock_out_at?->format('H:i'),
                'total_break_time' => $breakMinutes > 0
                    ? sprintf('%d:%02d', intdiv($breakMinutes, 60), $breakMinutes % 60)
                    : null,
                'total_time' => $totalMinutes !== null
                    ? sprintf('%d:%02d', intdiv($totalMinutes, 60), $totalMinutes % 60)
                    : null,
            ]);
        });
    }
}
