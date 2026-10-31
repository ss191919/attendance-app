<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockOutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 退勤済みの場合、再度退勤しても退勤時刻が変更されないこと
     */
    public function test_cannot_clock_out_twice(): void
    {
        Carbon::setTestNow('2026-10-11 16:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
                'clock_out_at' => '2026-10-11 15:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'clock_out',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseHas('attendances', [
                'id' => $attendance->id,
                'clock_out_at' => '2026-10-11 15:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 退勤すると現在日時が退勤時刻として保存されること
     */
    public function test_clock_out_saves_current_time(): void
    {
        Carbon::setTestNow('2026-10-11 18:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'clock_out',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseHas('attendances', [
                'id' => $attendance->id,
                'clock_out_at' => '2026-10-11 18:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
