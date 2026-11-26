<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceCorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_correction_request_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-application-list');
        $response->assertSee('申請一覧');
    }

    public function test_admin_can_view_pending_correction_requests(): void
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
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-07 09:30:00',
            'requested_clock_out_at' => '2026-10-07 18:30:00',
            'note' => '出勤時刻の修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('テストスタッフ');
        $response->assertSee('出勤時刻の修正申請');
        $response->assertSee('承認待ち');
        $response->assertSee(
            '/stamp_correction_request/approve/'.$correction->id
        );
    }

    public function test_admin_can_view_approved_correction_requests(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => '承認済みスタッフ',
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-08',
            'clock_in_at' => '2026-10-08 09:30:00',
            'clock_out_at' => '2026-10-08 18:30:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-08 09:30:00',
            'requested_clock_out_at' => '2026-10-08 18:30:00',
            'note' => '退勤時刻の修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('承認済みスタッフ');
        $response->assertSee('退勤時刻の修正申請');
        $response->assertSee('承認済み');
        $response->assertSee(
            '/stamp_correction_request/approve/'.$correction->id
        );
    }

    public function test_admin_can_view_correction_request_details(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => '詳細確認スタッフ',
            'admin_status' => false,
        ]);

        $attendance = Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-09',
            'clock_in_at' => '2026-10-09 09:00:00',
            'clock_out_at' => '2026-10-09 18:00:00',
        ]);

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-09 09:30:00',
            'requested_clock_out_at' => '2026-10-09 18:30:00',
            'note' => '打刻時刻の修正',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/approve/'.$correction->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-application-detail');
        $response->assertSee('詳細確認スタッフ');
        $response->assertSee('09:30');
        $response->assertSee('18:30');
        $response->assertSee('打刻時刻の修正');
    }

    public function test_admin_can_view_pending_requests_from_multiple_staff_members(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        foreach (['スタッフA', 'スタッフB'] as $index => $name) {
            $staff = User::factory()->create([
                'name' => $name,
                'admin_status' => false,
            ]);

            $attendance = Attendance::create([
                'user_id' => $staff->id,
                'work_date' => '2026-10-15',
                'clock_in_at' => '2026-10-15 09:00:00',
                'clock_out_at' => '2026-10-15 18:00:00',
            ]);

            AttendanceCorrectionRequest::create([
                'attendance_id' => $attendance->id,
                'requested_clock_in_at' => '2026-10-15 09:30:00',
                'requested_clock_out_at' => '2026-10-15 18:30:00',
                'note' => '申請理由'.($index + 1),
                'status' => AttendanceCorrectionRequest::STATUS_PENDING,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);
        $response->assertSee('スタッフA');
        $response->assertSee('スタッフB');
        $response->assertSee('申請理由1');
        $response->assertSee('申請理由2');
    }
}
