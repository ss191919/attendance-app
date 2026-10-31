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

    public function show(Request $request, int $id)
    {
        $application = Correction::whereHas('attendance', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->findOrFail($id);

        return redirect()->route(
            'attendance.show',
            $application->attendance_id
        );
    }
}
