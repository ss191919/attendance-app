<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Services\AttendanceDetailService;
use App\Services\AttendanceListService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = now();
        $formattedDate = $today->locale('ja')->isoFormat('YYYY年M月D日(ddd)');
        $formattedTime = $today->format('H:i');

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('work_date', $today->toDateString())
            ->first();

        if (! $attendance) {
            $user->attendance_status = '勤務外';
        } elseif ($attendance->clock_out_at !== null) {
            $user->attendance_status = '退勤済';
        } elseif ($attendance->breakTimes()->whereNull('break_end_at')->exists()) {
            $user->attendance_status = '休憩中';
        } else {
            $user->attendance_status = '出勤中';
        }

        return view('user.attendance-register', compact(
            'user',
            'formattedDate',
            'formattedTime'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'action' => ['required', 'in:clock_in,break_in,break_out,clock_out'],
        ]);

        $user = $request->user();
        $today = now();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('work_date', $today->toDateString())
            ->first();

        if ($request->action === 'clock_in') {
            if (! $attendance) {
                Attendance::create([
                    'user_id' => $user->id,
                    'work_date' => $today->toDateString(),
                    'clock_in_at' => $today,
                ]);
            }
        }

        if ($request->action === 'break_in') {
            if ($attendance && $attendance->clock_out_at === null) {
                $isOnBreak = $attendance->breakTimes()
                    ->whereNull('break_end_at')
                    ->exists();

                if (! $isOnBreak) {
                    BreakTime::create([
                        'attendance_id' => $attendance->id,
                        'break_start_at' => $today,
                    ]);
                }
            }
        }

        if ($request->action === 'break_out') {
            if ($attendance && $attendance->clock_out_at === null) {
                $breakTime = $attendance->breakTimes()
                    ->whereNull('break_end_at')
                    ->first();

                if ($breakTime) {
                    $breakTime->update([
                        'break_end_at' => $today,
                    ]);
                }
            }
        }

        if ($request->action === 'clock_out') {
            if ($attendance && $attendance->clock_out_at === null) {
                $isOnBreak = $attendance->breakTimes()
                    ->whereNull('break_end_at')
                    ->exists();

                if (! $isOnBreak) {
                    $attendance->update([
                        'clock_out_at' => $today,
                    ]);
                }
            }
        }

        return redirect()->route('attendance.index');
    }

    public function list(Request $request, AttendanceListService $service)
    {
        $date = $request->filled('date')
            ? Carbon::parse($request->query('date'))->startOfMonth()
            : now()->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $attendances = $service->getMonthlyAttendances(
            $request->user()->id,
            $date
        );

        $formattedAttendanceRecords = $service->formatAttendances($attendances, $date);

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    public function show(
        Request $request,
        int $id,
        AttendanceDetailService $service
    ) {
        $user = $request->user();

        if ($user->admin_status) {
            $attendance = Attendance::with(['user', 'breakTimes'])
                ->findOrFail($id);

            $attendanceRecord = $service->formatAttendance(
                $attendance,
                false
            );
            $user = $attendance->user;

            return view(
                'admin.admin-detail',
                compact('user', 'attendanceRecord')
            );
        }

        $attendance = $service->getAttendance(
            $id,
            $user->id
        );

        $data = $service->formatAttendance($attendance);

        return view('user.user-detail', compact('user', 'data'));
    }
}
