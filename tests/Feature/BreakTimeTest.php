<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BreakTimeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 休憩開始時刻が正しく保存されること
     */
    public function test_break_start_saves_current_time(): void
    {
        Carbon::setTestNow('2026-10-11 12:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $response = $this->actingAs($user)->post('/attendance', [
                'action' => 'break_in',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseHas('break_times', [
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 休憩終了時刻が正しく保存されること
     */
    public function test_break_end_saves_current_time(): void
    {
        Carbon::setTestNow('2026-10-11 13:00:00');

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
                'action' => 'break_out',
            ]);

            $response->assertRedirect(route('attendance.index'));

            $this->assertDatabaseHas('break_times', [
                'id' => $breakTime->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => '2026-10-11 13:00:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 1日に複数回の休憩を記録できること
     */
    public function test_can_take_multiple_breaks(): void
    {
        $user = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'work_date' => '2026-10-11',
            'clock_in_at' => '2026-10-11 09:00:00',
        ]);

        try {
            Carbon::setTestNow('2026-10-11 12:00:00');

            $this->actingAs($user)->post('/attendance', [
                'action' => 'break_in',
            ]);

            Carbon::setTestNow('2026-10-11 12:30:00');

            $this->post('/attendance', [
                'action' => 'break_out',
            ]);

            Carbon::setTestNow('2026-10-11 15:00:00');

            $this->post('/attendance', [
                'action' => 'break_in',
            ]);

            Carbon::setTestNow('2026-10-11 15:15:00');

            $this->post('/attendance', [
                'action' => 'break_out',
            ]);

            $this->assertDatabaseCount('break_times', 2);

            $this->assertDatabaseHas('break_times', [
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => '2026-10-11 12:30:00',
            ]);

            $this->assertDatabaseHas('break_times', [
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 15:00:00',
                'break_end_at' => '2026-10-11 15:15:00',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
