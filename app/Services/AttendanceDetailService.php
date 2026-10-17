<?php

namespace App\Services;

use App\Models\Attendance;

class AttendanceDetailService
{
    public function getAttendance(int $attendanceId, int $userId): Attendance
    {
        return Attendance::with('breakTimes')
            ->where('user_id', $userId)
            ->findOrFail($attendanceId);
    }

    public function formatAttendance(Attendance $attendance): array
    {
        $pendingApplication = $attendance->correctionRequests()
            ->where('status', 'pending')
            ->first();

        $breaks = $attendance->breakTimes
            ->sortBy('break_start_at')
            ->map(function ($breakTime) {
                return [
                    'break_in' => $breakTime->break_start_at?->format('H:i') ?? '',
                    'break_out' => $breakTime->break_end_at?->format('H:i') ?? '',
                ];
            })
            ->values()
            ->all();

        return [
            'id' => $attendance->id,
            'year' => $attendance->work_date->format('Y年'),
            'date' => $attendance->work_date->format('n月j日'),
            'clock_in' => $attendance->clock_in_at?->format('H:i') ?? '',
            'clock_out' => $attendance->clock_out_at?->format('H:i') ?? '',
            'breaks' => $breaks,
            'comment' => $attendance->note ?? '',
            'application' => $pendingApplication,
        ];
    }
}
