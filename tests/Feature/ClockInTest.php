<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockInTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 出勤すると現在日時が出勤時刻として保存されること
     */
    public function test_clock_in_saves_current_time(): void
    {
        Carbon::setTestNow('2026-10-11 09:00:00');

        try {
            $user = User::factory()->create();

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'clock_in',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseHas('attendances', [
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 出勤済みの場合、再度出勤しても記録が増えないこと
     */
    public function test_cannot_clock_in_twice(): void
    {
        Carbon::setTestNow('2026-10-11 10:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'clock_in',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseCount('attendances', 1);

            $this->assertDatabaseHas('attendances', [
                'id' => $attendance->id,
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
