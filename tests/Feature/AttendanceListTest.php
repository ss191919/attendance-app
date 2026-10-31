<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 自分の勤怠情報が全て表示されること
     */
    public function test_displays_own_attendance_records(): void
    {
        Carbon::setTestNow('2026-10-17 09:00:00');

        try {
            $user = User::factory()->create();
            $otherUser = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-10',
                'clock_in_at' => '2026-10-10 09:00:00',
                'clock_out_at' => '2026-10-10 18:00:00',
            ]);

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 10:00:00',
                'clock_out_at' => '2026-10-11 19:00:00',
            ]);

            Attendance::create([
                'user_id' => $otherUser->id,
                'work_date' => '2026-10-12',
                'clock_in_at' => '2026-10-12 07:15:00',
                'clock_out_at' => '2026-10-12 16:15:00',
            ]);

            $response = $this->actingAs($user)
                ->get('/attendance/list');

            $response->assertOk()
                ->assertSee('10/10')
                ->assertSee('10/11')
                ->assertSee('09:00')
                ->assertSee('18:00')
                ->assertSee('10:00')
                ->assertSee('19:00')
                ->assertDontSee('07:15')
                ->assertDontSee('16:15');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 勤怠一覧画面に現在の月が表示されること
     */
    public function test_displays_current_month(): void
    {
        Carbon::setTestNow('2026-10-17 09:00:00');

        try {
            $user = User::factory()->create();

            $response = $this->actingAs($user)
                ->get('/attendance/list');

            $response->assertOk()
                ->assertSee('2026/10');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 前月の勤怠情報が表示されること
     */
    public function test_displays_previous_month(): void
    {
        Carbon::setTestNow('2026-10-17 09:00:00');

        try {
            $user = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-09-15',
                'clock_in_at' => '2026-09-15 08:30:00',
                'clock_out_at' => '2026-09-15 17:30:00',
            ]);

            $response = $this->actingAs($user)
                ->get('/attendance/list?date=2026-09');

            $response->assertOk()
                ->assertSee('2026/09')
                ->assertSee('09/15')
                ->assertSee('08:30')
                ->assertSee('17:30');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 翌月の勤怠情報が表示されること
     */
    public function test_displays_next_month(): void
    {
        Carbon::setTestNow('2026-10-17 09:00:00');

        try {
            $user = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-11-15',
                'clock_in_at' => '2026-11-15 09:30:00',
                'clock_out_at' => '2026-11-15 18:30:00',
            ]);

            $response = $this->actingAs($user)
                ->get('/attendance/list?date=2026-11');

            $response->assertOk()
                ->assertSee('2026/11')
                ->assertSee('11/15')
                ->assertSee('09:30')
                ->assertSee('18:30');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 複数回の休憩時間が合算され、勤怠一覧に表示されること
     */
    public function test_displays_total_break_time(): void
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

            BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 12:00:00',
                'break_end_at' => '2026-10-11 12:30:00',
            ]);

            BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 15:00:00',
                'break_end_at' => '2026-10-11 15:15:00',
            ]);

            $response = $this->actingAs($user)
                ->get('/attendance/list');

            $response->assertOk()
                ->assertSee('0:45')
                ->assertSee('8:15');
        } finally {
            Carbon::setTestNow();
        }
    }
}
