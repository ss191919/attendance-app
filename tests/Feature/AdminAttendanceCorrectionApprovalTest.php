<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakCorrectionRequest;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceCorrectionApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_updates_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-10',
            'clock_in_at' => '2026-10-10 09:00:00',
            'clock_out_at' => '2026-10-10 18:00:00',
            'note' => '修正前の備考',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-10 09:30:00',
            'requested_clock_out_at' => '2026-10-10 18:30:00',
            'note' => '打刻時刻を修正',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)
            ->post('/stamp_correction_request/approve/'.$correction->id);

        $response->assertRedirect(
            '/stamp_correction_request/approve/'.$correction->id
        );

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->id,
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-10 09:30:00',
            'clock_out_at' => '2026-10-10 18:30:00',
            'note' => '打刻時刻を修正',
        ]);
    }

    public function test_approval_updates_break_times(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-11',
            'clock_in_at' => '2026-10-11 09:00:00',
            'clock_out_at' => '2026-10-11 18:00:00',
        ]);

        BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-11 12:00:00',
            'break_end_at' => '2026-10-11 13:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-11 09:00:00',
            'requested_clock_out_at' => '2026-10-11 18:00:00',
            'note' => '休憩時間の修正',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        BreakCorrectionRequest::create([
            'attendance_correction_request_id' => $correction->id,
            'break_start_at' => '2026-10-11 12:30:00',
            'break_end_at' => '2026-10-11 13:30:00',
        ]);

        $response = $this->actingAs($admin)
            ->post('/stamp_correction_request/approve/'.$correction->id);

        $response->assertRedirect(
            '/stamp_correction_request/approve/'.$correction->id
        );

        $this->assertDatabaseHas('break_times', [
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-11 12:30:00',
            'break_end_at' => '2026-10-11 13:30:00',
        ]);

        $this->assertDatabaseMissing('break_times', [
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-11 12:00:00',
            'break_end_at' => '2026-10-11 13:00:00',
        ]);

        $this->assertDatabaseCount('break_times', 1);
    }

    public function test_approving_twice_does_not_duplicate_break_times(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-12',
            'clock_in_at' => '2026-10-12 09:00:00',
            'clock_out_at' => '2026-10-12 18:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-12 09:30:00',
            'requested_clock_out_at' => '2026-10-12 18:30:00',
            'note' => '二重承認の確認',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        BreakCorrectionRequest::create([
            'attendance_correction_request_id' => $correction->id,
            'break_start_at' => '2026-10-12 12:00:00',
            'break_end_at' => '2026-10-12 13:00:00',
        ]);

        $url = '/stamp_correction_request/approve/'.$correction->id;

        $this->actingAs($admin)->post($url)->assertRedirect($url);

        $breakId = BreakTime::where('attendance_id', $attendance->id)
            ->firstOrFail()
            ->id;

        $this->post($url)->assertRedirect($url);

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->id,
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);

        $this->assertDatabaseHas('break_times', [
            'id' => $breakId,
            'attendance_id' => $attendance->id,
        ]);

        $this->assertDatabaseCount('break_times', 1);
    }
}
