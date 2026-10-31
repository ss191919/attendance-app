<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AttendanceListService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        // 管理者を除いた一般スタッフを取得
        $users = User::where('admin_status', false)
            ->orderBy('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    public function show(Request $request, int $id, AttendanceListService $service)
    {
        // 対象スタッフを取得（管理者は除外）
        $user = User::where('admin_status', false)
            ->findOrFail($id);

        // 年月の入力形式を検証
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m'],
        ]);

        // 指定月がなければ当月を表示
        $date = $request->filled('date')
            ? Carbon::createFromFormat('!Y-m', $request->query('date'))
            : now()->startOfMonth();

        // 前月・翌月
        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        // 対象スタッフの月次勤怠を取得・整形
        $attendances = $service->getMonthlyAttendances($user->id, $date);
        $formattedAttendanceRecords = $service->formatAttendances($attendances, $date);

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }
}
