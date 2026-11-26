<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceCorrectionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_user_cannot_approve_correction_requests(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-13',
            'clock_in_at' => '2026-10-13 09:00:00',
            'clock_out_at' => '2026-10-13 18:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-13 09:30:00',
            'requested_clock_out_at' => '2026-10-13 18:30:00',
            'note' => '権限確認用',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->post('/stamp_correction_request/approve/'.$correction->id);

        $response->assertStatus(403);

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->id,
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-13 09:00:00',
            'clock_out_at' => '2026-10-13 18:00:00',
        ]);
    }

    public function test_guest_cannot_approve_correction_requests(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-14',
            'clock_in_at' => '2026-10-14 09:00:00',
            'clock_out_at' => '2026-10-14 18:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-14 09:30:00',
            'requested_clock_out_at' => '2026-10-14 18:30:00',
            'note' => '未ログイン確認用',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->post(
            '/stamp_correction_request/approve/'.$correction->id
        );

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('attendance_correction_requests', [
            'id' => $correction->id,
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in_at' => '2026-10-14 09:00:00',
            'clock_out_at' => '2026-10-14 18:00:00',
        ]);
    }

    public function test_general_user_can_view_general_correction_request_list(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertViewIs('user.user-application-list');
    }

    public function test_general_user_cannot_view_approval_details(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/approve/1');

        $response->assertForbidden();
    }

    public function test_guest_cannot_view_approval_details(): void
    {
        $response = $this->get('/stamp_correction_request/approve/1');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
