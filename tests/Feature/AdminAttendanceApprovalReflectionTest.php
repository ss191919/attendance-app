<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceApprovalReflectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_correction_is_reflected_in_attendance_details(): void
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
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-10 09:30:00',
            'requested_clock_out_at' => '2026-10-10 18:30:00',
            'note' => '承認後の画面反映確認',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        BreakCorrectionRequest::create([
            'attendance_correction_request_id' => $correction->id,
            'break_start_at' => '2026-10-10 12:30:00',
            'break_end_at' => '2026-10-10 13:30:00',
        ]);

        $this->actingAs($admin)
            ->post('/stamp_correction_request/approve/'.$correction->id)
            ->assertRedirect();

        $response = $this->actingAs($staff)
            ->get('/attendance/'.$attendance->id);

        $response->assertOk()
            ->assertSee('value="09:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:30"', false)
            ->assertSee('value="13:30"', false);
    }
}
