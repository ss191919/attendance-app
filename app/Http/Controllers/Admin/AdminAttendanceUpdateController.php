<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminAttendanceUpdateController extends Controller
{
    public function update(AttendanceCorrectionRequest $request, int $id)
    {
        abort_unless($request->user()->admin_status, 403);

        $attendance = Attendance::findOrFail($id);
        $validated = $request->validated();
        $date = $attendance->work_date->format('Y-m-d');

        DB::transaction(function () use ($attendance, $validated, $date) {
            $attendance->update([
                'clock_in_at' => Carbon::parse($date . ' ' . $validated['new_clock_in']),
                'clock_out_at' => Carbon::parse($date . ' ' . $validated['new_clock_out']),
                'note' => $validated['comment'],
            ]);

            $attendance->breakTimes()->delete();

            $breakIns = $validated['new_break_in'] ?? [];
            $breakOuts = $validated['new_break_out'] ?? [];

            foreach ($breakIns as $index => $breakIn) {
                $breakOut = $breakOuts[$index] ?? null;

                if (!$breakIn || !$breakOut) {
                    continue;
                }

                $attendance->breakTimes()->create([
                    'break_start_at' => Carbon::parse($date . ' ' . $breakIn),
                    'break_end_at' => Carbon::parse($date . ' ' . $breakOut),
                ]);
            }
        });

        return redirect()->route('attendance.show', $attendance->id);
    }
}
