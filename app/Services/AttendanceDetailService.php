<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;

class AttendanceDetailService
{
    public function getAttendance(int $attendanceId, int $userId): Attendance
    {
        return Attendance::with('breakTimes')
            ->where('user_id', $userId)
            ->findOrFail($attendanceId);
    }

    public function formatAttendance(
        Attendance $attendance,
        bool $showPendingApplication = true
    ): array {
        $pendingApplication = $showPendingApplication
            ? $attendance->correctionRequests()
                ->with('breakCorrectionRequests')
                ->where('status', AttendanceCorrectionRequest::STATUS_PENDING)
                ->first()
            : null;

        $breakTimes = $pendingApplication
            ? $pendingApplication->breakCorrectionRequests
            : $attendance->breakTimes;

        $breaks = $breakTimes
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
            'clock_in' => $pendingApplication
                ? ($pendingApplication->requested_clock_in_at?->format('H:i') ?? '')
                : ($attendance->clock_in_at?->format('H:i') ?? ''),

            'clock_out' => $pendingApplication
                ? ($pendingApplication->requested_clock_out_at?->format('H:i') ?? '')
                : ($attendance->clock_out_at?->format('H:i') ?? ''),

            'breaks' => $breaks,

            'comment' => $pendingApplication
                ? ($pendingApplication->note ?? '')
                : ($attendance->note ?? ''),

            'application' => $pendingApplication,
        ];
    }
}
