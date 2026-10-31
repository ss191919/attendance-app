<?php

namespace Tests\Feature;

use App\Models\Attendance;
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
            ->get('/attendance/' . $attendance->id);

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
            ->get('/attendance/' . $attendance->id);

        $response->assertOk()
            ->assertSee('value="12:00"', false)
            ->assertSee('value="12:45"', false);
    }
}

