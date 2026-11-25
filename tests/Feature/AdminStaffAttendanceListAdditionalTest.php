<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffAttendanceListAdditionalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * スタッフ別月次勤怠一覧に休憩時間と実働時間が表示されること
     */
    public function test_admin_can_view_staff_break_and_working_times(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-07 12:00:00',
            'break_end_at' => '2026-10-07 13:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertSee('1:00');
        $response->assertSee('8:00');

        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            $record = $records->firstWhere('id', $attendance->id);

            return $record !== null
                && $record['total_break_time'] === '1:00'
                && $record['total_time'] === '8:00';
        });
    }

    /**
     * スタッフ別月次勤怠一覧に勤怠詳細へのリンクが表示されること
     */
    public function test_admin_can_view_staff_attendance_detail_link(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertSee(
            'href="'.url('/attendance/'.$attendance->id).'"',
            false
        );
    }
}
