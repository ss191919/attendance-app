<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceListService
{
    public function __construct(
        private AttendanceTimeService $attendanceTimeService
    ) {}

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
                $breakMinutes = $this->attendanceTimeService
                    ->calculateBreakMinutes($attendance);

                $totalMinutes = $this->attendanceTimeService
                    ->calculateWorkingMinutes($attendance, $breakMinutes);
            }

            $formatted->push([
                'id' => $attendance?->id,
                'date' => $day->locale('ja')->isoFormat('MM/DD(ddd)'),
                'clock_in' => $attendance?->clock_in_at?->format('H:i') ?? '',
                'clock_out' => $attendance?->clock_out_at?->format('H:i') ?? '',
                'total_break_time' => $breakMinutes > 0
                    ? $this->attendanceTimeService->formatMinutes($breakMinutes)
                    : '',
                'total_time' => $totalMinutes !== null
                    ? $this->attendanceTimeService->formatMinutes($totalMinutes)
                    : '',
            ]);
        }

        return $formatted;
    }
}
