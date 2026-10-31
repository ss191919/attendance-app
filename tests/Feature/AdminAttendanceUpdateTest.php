<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 管理者が出勤・退勤時刻と備考を直接修正できること
     */
    public function test_admin_can_update_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前',
        ]);

        $response = $this->actingAs($admin)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '08:30',
                'new_clock_out' => '17:30',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '管理者による修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'user_id' => $staff->id,
            'clock_in_at' => '2026-10-17 08:30:00',
            'clock_out_at' => '2026-10-17 17:30:00',
            'note' => '管理者による修正',
        ]);
    }
    /**
     * 管理者が休憩時間を修正できること
     */
    public function test_admin_can_update_break_times(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前',
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 13:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:15'],
                'new_break_out' => ['12:45'],
                'comment' => '休憩時間を修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id);

        $this->assertDatabaseHas('break_times', [
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-17 12:15:00',
            'break_end_at' => '2026-10-17 12:45:00',
        ]);

        $this->assertDatabaseMissing('break_times', [
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 13:00:00',
        ]);
    }
    /**
     * 管理者の修正内容が一般ユーザーの勤怠詳細にも反映されること
     */
    public function test_admin_update_is_reflected_in_staff_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前',
        ]);

        $this->actingAs($admin)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '08:30',
                'new_clock_out' => '17:30',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '管理者による修正',
            ])
            ->assertRedirect('/attendance/' . $attendance->id);

        $response = $this->actingAs($staff)
            ->get('/attendance/' . $attendance->id);

        $response->assertOk()
            ->assertSee('value="08:30"', false)
            ->assertSee('value="17:30"', false)
            ->assertSee('管理者による修正');
    }
}