<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest as Correction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionController extends Controller
{
    public function store(AttendanceCorrectionRequest $request, int $id)
    {
        $attendance = Attendance::where('user_id', $request->user()->id)
            ->findOrFail($id);

        // 承認待ちの申請がある場合は重複申請を防ぐ
        if (
            $attendance->correctionRequests()
                ->where('status', Correction::STATUS_PENDING)
                ->exists()
        ) {
            return redirect()
                ->route('attendance.show', $attendance->id);
        }

        $validated = $request->validated();
        $date = $attendance->work_date->format('Y-m-d');

        DB::transaction(function () use ($attendance, $validated, $date) {
            $correction = $attendance->correctionRequests()->create([
                'requested_clock_in_at' => Carbon::parse(
                    $date . ' ' . $validated['new_clock_in']
                ),
                'requested_clock_out_at' => Carbon::parse(
                    $date . ' ' . $validated['new_clock_out']
                ),
                'note' => $validated['comment'],
                'status' => Correction::STATUS_PENDING,
            ]);

            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                // 開始・終了が両方空欄の休憩行は保存しない
                if (!$breakIn || !$breakOut) {
                    continue;
                }

                $correction->breakCorrectionRequests()->create([
                    'break_start_at' => Carbon::parse($date . ' ' . $breakIn),
                    'break_end_at' => Carbon::parse($date . ' ' . $breakOut),
                ]);
            }
        });

        return redirect()->route('attendance.show', $attendance->id);
    }
}