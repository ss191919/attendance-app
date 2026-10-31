<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceListService
{
    public function getMonthlyAttendances(int $userId, Carbon $date)
    {
        return Attendance::with('breakTimes')
            ->where('user_id', $userId)
            ->whereBetween('work_date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('work_date')
            ->get();
    }

    public function formatAttendances($attendances, Carbon $date)
    {
        $records = $attendances->keyBy(
            fn ($attendance) => $attendance->work_date->format('Y-m-d')
        );

        $formatted = collect();

        for (
            $day = $date->copy()->startOfMonth();
            $day->lte($date->copy()->endOfMonth());
            $day->addDay()
        ) {

            $attendance = $records->get($day->format('Y-m-d'));

            $breakMinutes = 0;
            $totalMinutes = null;

            if ($attendance) {
                foreach ($attendance->breakTimes as $breakTime) {
                    if ($breakTime->break_start_at && $breakTime->break_end_at) {
                        $breakMinutes += $breakTime->break_start_at
                            ->diffInMinutes($breakTime->break_end_at);
                    }
                }

                if ($attendance->clock_in_at && $attendance->clock_out_at) {
                    $totalMinutes = $attendance->clock_in_at
                        ->diffInMinutes($attendance->clock_out_at)
                        - $breakMinutes;
                }
            }

            $formatted->push([
                'id' => $attendance?->id,
                'date' => $day->locale('ja')->isoFormat('MM/DD(ddd)'),
                'clock_in' => $attendance?->clock_in_at?->format('H:i') ?? '',
                'clock_out' => $attendance?->clock_out_at?->format('H:i') ?? '',
                'total_break_time' => $breakMinutes > 0
                    ? sprintf('%d:%02d', intdiv($breakMinutes, 60), $breakMinutes % 60)
                    : '',
                'total_time' => $totalMinutes !== null
                    ? sprintf('%d:%02d', intdiv($totalMinutes, 60), $totalMinutes % 60)
                    : '',
            ]);
        }

        return $formatted;
    }
}
