<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceUpdateAdditionalValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 休憩開始時刻が出勤時刻より前の場合は修正できないこと
     */
    public function test_admin_cannot_update_when_break_start_is_before_clock_in(): void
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
            ->from('/attendance/'.$attendance->id)
            ->post('/attendance/'.$attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['08:00'],
                'new_break_out' => ['10:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertRedirect('/attendance/'.$attendance->id)
            ->assertSessionHasErrors([
                'new_break_in.0' => '休憩時間が不適切な値です',
            ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前',
        ]);

        $this->assertDatabaseCount('break_times', 0);
    }
    /**
     * 休憩終了時刻が休憩開始時刻より前の場合は修正できないこと
     */
    public function test_admin_cannot_update_when_break_end_is_before_break_start(): void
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
            ->from('/attendance/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['13:00'],
                'new_break_out' => ['12:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertRedirect('/attendance/' . $attendance->id)
            ->assertSessionHasErrors([
                'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
            ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前',
        ]);

        $this->assertDatabaseCount('break_times', 0);
    }
}
