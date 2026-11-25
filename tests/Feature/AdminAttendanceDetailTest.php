<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 管理者が選択したスタッフの勤怠詳細を表示できること
     */
    public function test_admin_can_view_selected_staff_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '勤怠確認テスト',
        ]);

        $response = $this->actingAs($admin)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('テストスタッフ')
            ->assertSee('2026年')
            ->assertSee('10月17日')
            ->assertSee('value="09:00"', false)
            ->assertSee('value="18:00"', false)
            ->assertSee('勤怠確認テスト');
    }

    /**
     * 管理者が選択したスタッフの休憩時間を確認できること
     */
    public function test_admin_can_view_selected_staff_break_times(): void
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
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 12:45:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="12:00"', false)
            ->assertSee('value="12:45"', false);
    }

    /**
     * 承認待ちの申請があっても管理者には元の勤怠記録を表示すること
     */
    public function test_admin_displays_actual_attendance_when_correction_is_pending(): void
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
            'note' => '元の備考',
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 13:00:00',
        ]);

        $application = $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '申請した備考',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $application->breakCorrectionRequests()->create([
            'break_start_at' => '2026-10-17 12:15:00',
            'break_end_at' => '2026-10-17 13:15:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="09:00"', false)
            ->assertSee('value="18:00"', false)
            ->assertSee('value="12:00"', false)
            ->assertSee('value="13:00"', false)
            ->assertSee('元の備考')
            ->assertDontSee('value="09:30"', false)
            ->assertDontSee('申請した備考');
    }
}
