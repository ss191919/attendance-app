<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠登録画面に現在の日付と時刻が正しく表示されること
     */
    public function test_current_date_and_time_are_displayed(): void
    {
        Carbon::setTestNow('2026-10-11 09:30:00');

        try {
            $user = User::factory()->create();

            $response = $this->actingAs($user)->get('/attendance');

            $response->assertOk();

            $response->assertViewHas('formattedDate', '2026年10月11日(日)');
            $response->assertViewHas('formattedTime', '09:30');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 出勤前は勤務外と表示されること
     */
    public function test_status_is_off_duty_before_clock_in(): void
    {
        Carbon::setTestNow('2026-10-11 08:00:00');

        try {
            $user = User::factory()->create();

            $response = $this->actingAs($user)->get('/attendance');

            $response->assertOk();
            $response->assertSee('勤務外');
            $response->assertSee('出勤');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 出勤後は出勤中と表示されること
     */
    public function test_status_is_working_after_clock_in(): void
    {
        Carbon::setTestNow('2026-10-11 10:00:00');

        try {
            $user = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $response = $this->actingAs($user)->get('/attendance');

            $response->assertOk();
            $response->assertSee('出勤中');
            $response->assertSee('value="clock_out"', false);
            $response->assertSee('value="break_in"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 休憩開始後は休憩中と表示されること
     */
    public function test_status_is_on_break_after_break_in(): void
    {
        Carbon::setTestNow('2026-10-11 12:30:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
            ]);

            $response = $this->actingAs($user)->get('/attendance');

            $response->assertOk();
            $response->assertSee('休憩中');
            $response->assertSee('value="break_out"', false);
            $response->assertDontSee('value="clock_out"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 退勤後は退勤済と表示されること
     */
    public function test_status_is_clocked_out_after_clock_out(): void
    {
        Carbon::setTestNow('2026-10-11 18:00:00');

        try {
            $user = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
                'clock_out_at' => '2026-10-11 17:00:00',
            ]);

            $response = $this->actingAs($user)->get('/attendance');

            $response->assertOk();
            $response->assertSee('退勤済');
            $response->assertSee('お疲れ様でした。');
            $response->assertDontSee('value="clock_in"', false);
            $response->assertDontSee('value="clock_out"', false);
        } finally {
            Carbon::setTestNow();
        }
    }
}
