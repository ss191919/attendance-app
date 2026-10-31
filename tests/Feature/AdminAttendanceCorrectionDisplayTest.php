<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\BreakCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceCorrectionDisplayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 承認待ちと承認済みの申請が正しいタブに分類されること
     */
    public function test_admin_can_view_corrections_in_correct_tabs(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        foreach ([
            ['2026-10-15', AttendanceCorrectionRequest::STATUS_PENDING, '承認待ちの申請'],
            ['2026-10-16', AttendanceCorrectionRequest::STATUS_APPROVED, '承認済みの申請'],
        ] as [$date, $status, $note]) {
            $attendance = Attendance::create([
                'user_id' => $staff->id,
                'work_date' => $date,
                'clock_in_at' => $date.' 09:00:00',
                'clock_out_at' => $date.' 18:00:00',
            ]);

            AttendanceCorrectionRequest::create([
                'attendance_id' => $attendance->id,
                'requested_clock_in_at' => $date.' 09:30:00',
                'requested_clock_out_at' => $date.' 18:30:00',
                'note' => $note,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertStatus(200);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<div class="tab__content" id="content1">(.*?)<\/div>/s',
            $html
        );

        $this->assertMatchesRegularExpression(
            '/<div class="tab__content" id="content2">(.*?)<\/div>/s',
            $html
        );

        preg_match(
            '/<div class="tab__content" id="content1">(.*?)<\/div>/s',
            $html,
            $pendingMatches
        );

        preg_match(
            '/<div class="tab__content" id="content2">(.*?)<\/div>/s',
            $html,
            $approvedMatches
        );

        $this->assertStringContainsString(
            '承認待ちの申請',
            $pendingMatches[1]
        );

        $this->assertStringNotContainsString(
            '承認済みの申請',
            $pendingMatches[1]
        );

        $this->assertStringContainsString(
            '承認済みの申請',
            $approvedMatches[1]
        );

        $this->assertStringNotContainsString(
            '承認待ちの申請',
            $approvedMatches[1]
        );
    }

    /**
     * 修正申請詳細画面に申請された休憩時間が表示されること
     */
    public function test_admin_can_view_requested_break_times(): void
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

        $correction = AttendanceCorrectionRequest::create([
            'attendance_id' => $attendance->id,
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '休憩時間の修正',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        BreakCorrectionRequest::create([
            'attendance_correction_request_id' => $correction->id,
            'break_start_at' => '2026-10-17 12:15:00',
            'break_end_at' => '2026-10-17 13:15:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/approve/'.$correction->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-application-detail');
        $response->assertSee('12:15');
        $response->assertSee('13:15');
        $response->assertSee('休憩時間の修正');
    }
}
