<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BreakTimeDisplayTest extends TestCase
{
    use RefreshDatabase;
    
    /**
      * 休憩開始後にステータスとボタン表示が切り替わること
      */
    public function test_break_start_changes_status_and_buttons(): void
    {
        Carbon::setTestNow('2026-10-11 12:00:00');

        try {
            $user = User::factory()->create();

            Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            $this->actingAs($user)
                ->get('/attendance')
                ->assertOk()
                ->assertSee('出勤中')
                ->assertSee('休憩入');

            $this->post('/attendance', [
                'action' => 'break_in',
            ])->assertRedirect(route('attendance.index'));

            $this->get('/attendance')
                ->assertOk()
                ->assertSee('休憩中')
                ->assertSee('休憩戻')
                ->assertDontSee('休憩入');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 休憩終了後にステータスとボタン表示が切り替わること
     */
    public function test_break_end_changes_status_and_buttons(): void
    {
        Carbon::setTestNow('2026-10-11 12:00:00');

        try {
            $user = User::factory()->create();

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'work_date' => '2026-10-11',
                'clock_in_at' => '2026-10-11 09:00:00',
            ]);

            BreakTime::create([
                'attendance_id' => $attendance->id,
                'break_start_at' => '2026-10-11 11:45:00',
            ]);

            $this->actingAs($user)
                ->get('/attendance')
                ->assertOk()
                ->assertSee('休憩中')
                ->assertSee('休憩戻');

            $this->post('/attendance', [
                'action' => 'break_out',
            ])->assertRedirect(route('attendance.index'));

            $this->get('/attendance')
                ->assertOk()
                ->assertSee('出勤中')
                ->assertSee('休憩入')
                ->assertDontSee('休憩戻');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 2回目の休憩開始・終了でもボタンが切り替わること
     */
    public function test_break_buttons_work_on_second_break(): void
    {
        Carbon::setTestNow('2026-10-11 12:00:00');

        try {
            $user = User::factory()->create();

            $this->actingAs($user)->post('/attendance', [
                'action' => 'clock_in',
            ]);

            $this->post('/attendance', ['action' => 'break_in']);
            $this->post('/attendance', ['action' => 'break_out']);

            $this->get('/attendance')
                ->assertOk()
                ->assertSee('出勤中')
                ->assertSee('休憩入');

            $this->post('/attendance', ['action' => 'break_in']);

            $this->get('/attendance')
                ->assertOk()
                ->assertSee('休憩中')
                ->assertSee('休憩戻');

            $this->post('/attendance', ['action' => 'break_out']);

            $this->get('/attendance')
                ->assertOk()
                ->assertSee('出勤中')
                ->assertSee('休憩入');
        } finally {
            Carbon::setTestNow();
        }
    }
}