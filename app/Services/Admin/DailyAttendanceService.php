<?php

namespace App\Services\Admin;

use App\Models\Attendance;
use App\Services\AttendanceTimeService;
use Carbon\Carbon;
use Illuminate\Support\Fluent;

class DailyAttendanceService
{
    public function __construct(
        private AttendanceTimeService $attendanceTimeService
    ) {}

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
            $breakMinutes = $this->attendanceTimeService
                ->calculateBreakMinutes($attendance);

            $totalMinutes = $this->attendanceTimeService
                ->calculateWorkingMinutes($attendance, $breakMinutes);

            return new Fluent([
                'id' => $attendance->id,
                'user_id' => $attendance->user_id,
                'clock_in' => $attendance->clock_in_at?->format('H:i'),
                'clock_out' => $attendance->clock_out_at?->format('H:i'),
                'total_break_time' => $breakMinutes > 0
                    ? $this->attendanceTimeService->formatMinutes($breakMinutes)
                    : null,
                'total_time' => $totalMinutes !== null
                    ? $this->attendanceTimeService->formatMinutes($totalMinutes)
                    : null,
            ]);
        });
    }
}
