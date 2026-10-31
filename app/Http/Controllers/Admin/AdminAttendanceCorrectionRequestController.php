<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrectionRequest as Correction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

class AdminAttendanceCorrectionRequestController extends Controller
{
    public function index()
    {
        $applications = Correction::with('attendance.user')
            ->latest()
            ->get()
            ->map(function ($application) {
                return new Fluent([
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
                ]);
            });

        return view('admin.admin-application-list', compact('applications'));
    }

    public function show(int $id)
    {
        $correction = Correction::with([
            'attendance.user',
            'breakCorrectionRequests',
        ])->findOrFail($id);

        $user = $correction->attendance->user;

        $proposalBreaks = $correction->breakCorrectionRequests
            ->map(function ($break) {
                return (object) [
                    'break_in' => $break->break_start_at,
                    'break_out' => $break->break_end_at,
                ];
            });

        $application = new Fluent([
            'id' => $correction->id,
            'new_date' => $correction->attendance->work_date,
            'new_clock_in' => $correction->requested_clock_in_at?->format('H:i'),
            'new_clock_out' => $correction->requested_clock_out_at?->format('H:i'),
            'proposalBreaks' => $proposalBreaks,
            'comment' => $correction->note,
            'approval_status' => $correction->status === Correction::STATUS_PENDING
                ? '承認待ち'
                : '承認済み',
        ]);

        return view('admin.admin-application-detail', compact(
            'application',
            'user'
        ));
    }

    /**
     * 勤怠修正申請を承認する
     */
    public function approve(int $id)
    {
        DB::transaction(function () use ($id) {
            // 対象の申請を取得し、同時更新を防ぐ
            $correction = Correction::lockForUpdate()->findOrFail($id);

            // 承認済みの場合は再処理しない
            if ($correction->status === Correction::STATUS_APPROVED) {
                return;
            }

            // 対象の勤怠を取得
            $attendance = $correction->attendance;

            // 出勤・退勤時刻と備考を更新
            $attendance->update([
                'clock_in_at' => $correction->requested_clock_in_at,
                'clock_out_at' => $correction->requested_clock_out_at,
                'note' => $correction->note,
            ]);

            // 既存の休憩データを削除
            $attendance->breakTimes()->delete();

            // 申請された休憩データを登録
            foreach ($correction->breakCorrectionRequests as $break) {
                $attendance->breakTimes()->create([
                    'break_start_at' => $break->break_start_at,
                    'break_end_at' => $break->break_end_at,
                ]);
            }

            // 申請状態を承認済みに変更
            $correction->update([
                'status' => Correction::STATUS_APPROVED,
            ]);
        });

        return redirect()->route('admin.correction.requests.show', $id);
    }
}
