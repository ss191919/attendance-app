<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest as Correction;
use Illuminate\Http\Request;

class AttendanceCorrectionRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $applications = Correction::with('attendance')
            ->whereHas('attendance', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->latest()
            ->get();

        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->id,
                'approval_status' => $application->status === Correction::STATUS_PENDING
                    ? '承認待ち'
                    : '承認済み',
                'date' => $application->attendance->work_date->format('Y/m/d'),
                'comment' => $application->note,
                'application_date' => $application->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', compact(
            'user',
            'formattedApplications'
        ));
    }
}