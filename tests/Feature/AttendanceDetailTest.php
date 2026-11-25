<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠詳細画面の名前がログインユーザーの氏名と一致すること
     */
    public function test_displays_logged_in_user_name(): void
    {
        $user = User::factory()->create([
            'name' => 'テストユーザー',
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('テストユーザー');
    }

    /**
     * 勤怠詳細画面の日付が選択した勤怠の日付と一致すること
     */
    public function test_displays_selected_attendance_date(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-09-15',
            'clock_in_at' => '2026-09-15 09:00:00',
            'clock_out_at' => '2026-09-15 18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('2026年')
            ->assertSee('9月15日');
    }

    /**
     * 勤怠詳細画面の出勤・退勤時刻が実際の打刻と一致すること
     */
    public function test_displays_actual_clock_in_and_out_times(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-09-15',
            'clock_in_at' => '2026-09-15 08:30:00',
            'clock_out_at' => '2026-09-15 17:45:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="08:30"', false)
            ->assertSee('value="17:45"', false);
    }

    /**
     * 勤怠詳細画面の休憩時刻が実際の休憩記録と一致すること
     */
    public function test_displays_actual_break_times(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-09-15',
            'clock_in_at' => '2026-09-15 09:00:00',
            'clock_out_at' => '2026-09-15 18:00:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-09-15 12:00:00',
            'break_end_at' => '2026-09-15 12:45:00',
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-09-15 15:00:00',
            'break_end_at' => '2026-09-15 15:15:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="12:00"', false)
            ->assertSee('value="12:45"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:15"', false);
    }

    /**
     * 他ユーザーの勤怠詳細にはアクセスできないこと
     */
    public function test_cannot_view_another_users_attendance(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $otherUser->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertNotFound();
    }

    /**
     * 承認待ちの場合は修正申請した時刻・休憩・備考を表示すること
     */
    public function test_displays_pending_correction_request_values(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
            'note' => '修正前の備考',
        ]);

        $attendance->breakTimes()->create([
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 13:00:00',
        ]);

        $application = $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '修正テスト',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $application->breakCorrectionRequests()->create([
            'break_start_at' => '2026-10-17 12:15:00',
            'break_end_at' => '2026-10-17 13:15:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="09:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:15"', false)
            ->assertSee('value="13:15"', false)
            ->assertSee('value="修正テスト"', false)
            ->assertSee('承認待ちのため修正できません')
            ->assertDontSee('value="修正前の備考"', false)
            ->assertDontSee('type="submit"', false);
    }
}
