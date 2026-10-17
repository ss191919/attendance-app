<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionValidationTest extends TestCase
{
    use RefreshDatabase;

    private function createAttendance(): Attendance
    {
        $user = User::factory()->create();

        return Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);
    }
    /**
     * 備考が未入力の場合、指定されたエラーが表示されること
     */
    public function test_comment_is_required(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->from('/attendance/detail/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '',
            ]);

        $response->assertSessionHasErrors([
            'comment' => '備考を記入してください',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    /**
     * 出勤時刻が退勤時刻より後の場合、エラーになること
     */
    public function test_clock_in_cannot_be_after_clock_out(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->from('/attendance/detail/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '19:00',
                'new_clock_out' => '18:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '出勤時刻の修正',
            ]);

        $response->assertSessionHasErrors([
            'new_clock_in' => '出勤時間もしくは退勤時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    /**
     * 休憩開始時刻が出勤時刻より前の場合、エラーになること
     */
    public function test_break_start_cannot_be_before_clock_in(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->from('/attendance/detail/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['08:00'],
                'new_break_out' => ['10:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    /**
     * 休憩開始時刻が退勤時刻より後の場合、エラーになること
     */
    public function test_break_start_cannot_be_after_clock_out(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->from('/attendance/detail/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['19:00'],
                'new_break_out' => ['20:00'],
                'comment' => '休憩開始時刻の修正',
            ]);

        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
    /**
     * 休憩終了時刻が退勤時刻より後の場合、エラーになること
     */
    public function test_break_end_cannot_be_after_clock_out(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->from('/attendance/detail/' . $attendance->id)
            ->post('/attendance/' . $attendance->id, [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['17:00'],
                'new_break_out' => ['19:00'],
                'comment' => '休憩終了時刻の修正',
            ]);

        $response->assertSessionHasErrors([
            'new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です',
        ]);

        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
}