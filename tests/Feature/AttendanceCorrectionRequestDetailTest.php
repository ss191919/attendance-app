<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionRequestDetailTest extends TestCase
{
    use RefreshDatabase;

    private function createTestCorrectionRequest(User $user, string $status): AttendanceCorrectionRequest
    {
        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-17',
            'clock_in_at' => '2026-10-17 09:00:00',
            'clock_out_at' => '2026-10-17 18:00:00',
        ]);

        return $attendance->correctionRequests()->create([
            'requested_clock_in_at' => '2026-10-17 09:30:00',
            'requested_clock_out_at' => '2026-10-17 18:30:00',
            'note' => '勤怠修正申請',
            'status' => $status,
        ]);
    }

    /**
     * 承認待ち申請から勤怠詳細へ遷移すると修正できないこと
     */
    public function test_pending_application_disables_editing(): void
    {
        $user = User::factory()->create();
        $application = $this->createTestCorrectionRequest($user, AttendanceCorrectionRequest::STATUS_PENDING);

        $response = $this->actingAs($user)
            ->get('/application/'.$application->id);

        $response->assertRedirect(
            route('attendance.show', $application->attendance_id)
        );

        $detailResponse = $this->get(
            route('attendance.show', $application->attendance_id)
        );

        $detailResponse->assertOk();
        $detailResponse->assertSee('承認待ちのため修正できません');
        $detailResponse->assertDontSee('type="submit"', false);
    }

    /**
     * 承認済み申請から勤怠詳細へ遷移すると通常画面が表示されること
     */
    public function test_approved_application_displays_normal_detail(): void
    {
        $user = User::factory()->create();
        $application = $this->createTestCorrectionRequest($user, AttendanceCorrectionRequest::STATUS_APPROVED);

        $response = $this->actingAs($user)
            ->get('/application/'.$application->id);

        $response->assertRedirect(
            route('attendance.show', $application->attendance_id)
        );

        $detailResponse = $this->get(
            route('attendance.show', $application->attendance_id)
        );

        $detailResponse->assertOk();
        $detailResponse->assertDontSee('承認待ちのため修正できません');
        $detailResponse->assertSee('type="submit"', false);
    }

    /**
     * 他ユーザーの修正申請詳細にはアクセスできないこと
     */
    public function test_cannot_access_other_users_application(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $application = $this->createTestCorrectionRequest($otherUser, AttendanceCorrectionRequest::STATUS_PENDING);

        $response = $this->actingAs($user)
            ->get('/application/'.$application->id);

        $response->assertNotFound();
    }

    /**
     * 存在しない修正申請IDは404を返すこと
     */
    public function test_nonexistent_application_returns_404(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/application/999999');

        $response->assertNotFound();
    }
}
