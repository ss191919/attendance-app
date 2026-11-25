<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * FN031：自分の承認待ち申請が表示されること
     */
    public function test_displays_own_pending_corrections(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '出勤時刻の修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertSee('承認待ち');
        $response->assertSee('出勤時刻の修正申請');
    }

    /**
     * FN032：自分の承認済み申請が表示されること
     */
    public function test_displays_own_approved_corrections(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '退勤時刻の修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertSee('承認済み');
        $response->assertSee('退勤時刻の修正申請');
    }

    /**
     * 他ユーザーの修正申請が一覧に表示されないこと
     */
    public function test_does_not_display_other_users_corrections(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $otherUser->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '他ユーザーの修正申請',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertDontSee('他ユーザーの修正申請');
    }

    /**
     * 承認待ち・承認済み申請の詳細リンクが正しい申請IDを指すこと
     */
    public function test_detail_links_point_to_correct_applications(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        $pending = $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '承認待ちの申請',
            'status' => AttendanceCorrectionRequest::STATUS_PENDING,
        ]);

        $approved = $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 10:00:00',
            'requested_clock_out_at' => '2026-10-17 19:00:00',
            'note' => '承認済みの申請',
            'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk()
            ->assertSee('href="'.url('/application/'.$pending->id).'"', false)
            ->assertSee('href="'.url('/application/'.$approved->id).'"', false);
    }
}
