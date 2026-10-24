<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 管理者はスタッフ別月次勤怠一覧を閲覧できる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $staff->id . '?date=2026-10');

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-attendance-list');
        $response->assertSee('テストスタッフさんの勤怠');
    }

    /** @test */
    public function 対象スタッフの勤怠情報が表示される()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        Attendance::create([
            'user_id' => $staff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 09:00:00',
            'clock_out_at' => '2026-10-07 18:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $staff->id . '?date=2026-10');

        $response->assertStatus(200);
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    /** @test */
    public function 他のスタッフの勤怠情報は表示されない()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherStaff = User::factory()->create([
            'admin_status' => false,
        ]);

        Attendance::create([
            'user_id' => $otherStaff->id,
            'work_date' => '2026-10-07',
            'clock_in_at' => '2026-10-07 10:15:00',
            'clock_out_at' => '2026-10-07 19:45:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $staff->id . '?date=2026-10');

        $response->assertStatus(200);
        $response->assertDontSee('10:15');
        $response->assertDontSee('19:45');
    }

    /** @test */
    public function 前月と翌月へ切り替えられる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $staff->id . '?date=2026-10');

        $response->assertStatus(200);
        $response->assertViewHas('previousMonth', '2026-09');
        $response->assertViewHas('nextMonth', '2026-11');
        $response->assertSee('2026/10');
    }

    /** @test */
    public function 存在しないスタッフIDは404になる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/999999');

        $response->assertStatus(404);
    }

    /** @test */
    public function 管理者アカウントの月次勤怠一覧は表示できない()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $admin->id);

        $response->assertStatus(404);
    }

    /** @test */
    public function 不正な年月指定はバリデーションエラーになる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/' . $staff->id . '?date=invalid');

        $response->assertSessionHasErrors('date');
    }

    /** @test */
    public function 一般ユーザーはスタッフ別月次勤怠一覧にアクセスできない()
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/attendance/staff/' . $staff->id);

        $response->assertStatus(403);
    }

    /** @test */
    public function 未ログインユーザーはログイン画面へリダイレクトされる()
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->get('/admin/attendance/staff/' . $staff->id);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}