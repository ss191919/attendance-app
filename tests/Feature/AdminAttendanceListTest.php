<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_daily_attendance_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-attendance-list');
        $response->assertSee('2026年10月07日の勤怠');
    }

    public function test_admin_can_view_staff_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'admin_status' => false,
        ]);

        Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertSee('テストスタッフ');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    public function test_admin_can_view_break_and_working_times(): void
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
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertViewHas('attendanceRecords', function ($records) use ($staff) {
            $record = $records->firstWhere('user_id', $staff->id);

            return $record !== null
                && $record->total_break_time === '1:00'
                && $record->total_time === '8:00';
        });
    }

    public function test_does_not_display_attendance_from_other_dates(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 10月7日の勤怠
        Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        // 10月8日の勤怠
        Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-08',
            'clock_in_at' => '2026-10-08 10:00:00',
            'clock_out_at' => '2026-10-08 19:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertSee('09:00');
        $response->assertDontSee('10:00');
    }

    public function test_displays_previous_and_next_day_links(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);

        $response->assertViewHas('previousDay', '2026-10-06');
        $response->assertViewHas('nextDay', '2026-10-08');

        $response->assertSee('date=2026-10-06');
        $response->assertSee('date=2026-10-08');
    }

    public function test_general_user_cannot_access_admin_attendance_list(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin/attendance/list');

        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_from_admin_attendance_list(): void
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}
