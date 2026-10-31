<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceListDetailLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 勤怠一覧の詳細リンクから対象日の勤怠詳細を表示できること
     */
    public function test_detail_link_opens_attendance_detail(): void
    {
        Carbon::setTestNow('2026-10-17 09:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
                'clock_out_at' => '2026-10-11 18:00:00',
            ]);

            $listResponse = $this->actingAs($user)
                ->get('/attendance/list');

            $listResponse->assertOk()
                ->assertSee(
                    'href="'.url('/attendance/'.$attendance->id).'"',
                    false
                );

            $detailResponse = $this->get('/attendance/'.$attendance->id);

            $detailResponse->assertOk()
                ->assertViewIs('user.user-detail');
        } finally {
            Carbon::setTestNow();
        }
    }
}
