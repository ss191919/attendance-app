<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrectionRequest as Correction;
use Illuminate\Support\Carbon;

class AdminAttendanceCorrectionRequestController extends Controller
{
    public function index()
    {
        $applications = Correction::with('attendance.user')
            ->latest()
            ->get()
            ->map(function ($application) {
                return (object) [
                    'id' => $application->id,
                    'approval_status' => $application->status === Correction::STATUS_PENDING
                        ? '承認待ち'
                        : '承認済み',
                    'user' => $application->attendance->user,
                    'AttendanceRecord' => (object) [
                        'date' => $application->attendance->work_date,
                    ],
                    'comment' => $application->note,
                    'application_date' => $application->created_at,
                ];
            });

        return view('admin.admin-application-list', compact('applications'));
    }
}