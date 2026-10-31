<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\DailyAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminAttendanceController extends Controller
{
    public function index(Request $request, DailyAttendanceService $service)
    {
        // 日付指定がなければ当日を表示
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $request->filled('date')
            ? Carbon::createFromFormat('!Y-m-d', $request->query('date'))
            : today();

        // 前日・翌日
        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        // 一般ユーザーの一覧
        $users = User::where('admin_status', false)
            ->orderBy('id')
            ->get();

        // 指定日の勤怠データを取得・整形
        $attendances = $service->getDailyAttendances($date);
        $attendanceRecords = $service->formatAttendances($attendances);

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }
}
