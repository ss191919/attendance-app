<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('admin_status', false)->get();
        $startDate = Carbon::today()->startOfMonth()->subMonth();
        $endDate = Carbon::yesterday();

        foreach ($users as $user) {
            $date = $startDate->copy();

            while ($date->lte($endDate)) {
                if ($date->isWeekday()) {
                    $workDate = $date->format('Y-m-d');

                    $attendance = Attendance::create([
                        'user_id' => $user->id,
                        'work_date' => $workDate,
                        'clock_in_at' => $workDate.' 09:00:00',
                        'clock_out_at' => $workDate.' 18:00:00',
                        'note' => null,
                    ]);

                    BreakTime::create([
                        'attendance_id' => $attendance->id,
                        'break_start_at' => $workDate.' 12:00:00',
                        'break_end_at' => $workDate.' 13:00:00',
                    ]);
                }

                $date->addDay();
            }
        }
    }
}
