<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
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
     * 正しい入力内容で勤怠修正申請を登録できること
     */
    public function test_attendance_correction_can_be_submitted(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $response = $this->actingAs($user)
            ->post('/attendance/'.$attendance->id, [
                'new_clock_in' => '09:30',
                'new_clock_out' => '18:30',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '出勤時間を修正します',
            ]);

        $response->assertRedirect(
            route('attendance.show', $attendance->id)
        );

        $this->assertDatabaseHas('attendance_correction_requests', [
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '出勤時間を修正します',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('break_correction_requests', [
            'break_start_at' => '2026-10-17 12:00:00',
            'break_end_at' => '2026-10-17 13:00:00',
        ]);

        // 承認前なので元の勤怠記録は変更されない
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);
    }

    /**
     * 承認待ち申請がある場合、勤怠詳細画面から再申請できないこと
     */
    public function test_pending_correction_disables_edit_form(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '出勤時間の修正',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk();
        $response->assertSee('承認待ちのため修正できません');
        $response->assertDontSee('type="submit"', false);
    }

    /**
     * 承認待ち申請がある場合、再申請しても登録されないこと
     */
    public function test_cannot_submit_duplicate_pending_correction(): void
    {
        $attendance = $this->createAttendance();
        $user = $attendance->user;

        $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '最初の修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->post('/attendance/'.$attendance->id, [
                'new_clock_in' => '10:00',
                'new_clock_out' => '19:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '2回目の修正申請',
            ]);

        $response->assertRedirect(
            route('attendance.show', $attendance->id)
        );

        $this->assertDatabaseCount('attendance_correction_requests', 1);

        $this->assertDatabaseMissing('attendance_correction_requests', [
            'attendance_id' => $attendance->id,
            'note' => '2回目の修正申請',
        ]);
    }

    /**
     * 他ユーザーの勤怠に修正申請できないこと
     */
    public function test_cannot_submit_correction_for_another_users_attendance(): void
    {
        $attendance = $this->createAttendance();

        // 勤怠の所有者とは別のユーザーでログイン
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->post('/attendance/'.$attendance->id, [
                'new_clock_in' => '09:30',
                'new_clock_out' => '18:30',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '他人の勤怠への修正申請',
            ]);

        // 他人の勤怠は404
        $response->assertNotFound();

        // 修正申請が登録されていないこと
        $this->assertDatabaseCount('attendance_correction_requests', 0);
    }
}
