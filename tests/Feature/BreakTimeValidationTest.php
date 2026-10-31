<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BreakTimeValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 休憩中に再度休憩開始しても記録が増えないこと
     */
    public function test_cannot_start_break_twice(): void
    {
        Carbon::setTestNow('2026-10-11 12:30:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $breakTime = BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'break_in',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseCount('break_times', 1);

            $this->assertDatabaseHas('break_times', [
                'id' => $breakTime->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => null,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 休憩終了後に再度休憩終了しても時刻が変更されないこと
     */
    public function test_cannot_end_break_twice(): void
    {
        Carbon::setTestNow('2026-10-11 13:30:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $breakTime = BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => '2026-10-11 13:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'break_out',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseCount('break_times', 1);

            $this->assertDatabaseHas('break_times', [
                'id' => $breakTime->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => '2026-10-11 13:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
