<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 管理者は日次勤怠一覧を閲覧できる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertViewIs('admin.admin-attendance-list');
        $response->assertSee('2026年10月07日の勤怠');
    }
    /** @test */
    public function 管理者はスタッフの勤怠情報を閲覧できる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'admin_status' => false,
        ]);

        \App\Models\Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertSee('テストスタッフ');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }
    /** @test */
    public function 管理者は休憩時間と合計勤務時間を確認できる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = \App\Models\Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        \App\Models\BreakTime::create([
            'attendance_id' => $attendance->id,
            'break_start_at' => '2026-10-07 12:00:00',
            'break_end_at' => '2026-10-07 13:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertViewHas('attendanceRecords', function ($records) use ($staff) {
            $record = $records->firstWhere('user_id', $staff->id);

            return $record !== null
                && $record->total_break_time === '1:00'
                && $record->total_time === '8:00';
        });
    }
    /** @test */
    public function 指定日以外の勤怠データは表示されない()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 10月7日の勤怠
        \App\Models\Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        // 10月8日の勤怠
        \App\Models\Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-08',
            'clock_in_at' => '2026-10-08 10:00:00',
            'clock_out_at' => '2026-10-08 19:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);
        $response->assertSee('09:00');
        $response->assertDontSee('10:00');
    }
    /** @test */
    public function 管理者は前日と翌日へ切り替えられる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-10-07');

        $response->assertStatus(200);

        $response->assertViewHas('previousDay', '2026-10-06');
        $response->assertViewHas('nextDay', '2026-10-08');

        $response->assertSee('date=2026-10-06');
        $response->assertSee('date=2026-10-08');
    }
    /** @test */
    public function 一般ユーザーは管理者日次勤怠一覧にアクセスできない()
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin/attendance/list');

        $response->assertStatus(403);
    }
    /** @test */
    public function 未ログインユーザーは管理者日次勤怠一覧にアクセスできない()
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}
