<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffListTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function 管理者はスタッフ一覧を閲覧できる()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-list');
    }

    /** @test */
    public function スタッフの名前とメールアドレスが表示される()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'email' => 'staff@example.com',
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertSee('テストスタッフ');
        $response->assertSee('staff@example.com');
    }

    /** @test */
    public function 管理者アカウントはスタッフ一覧に表示されない()
    {
        $admin = User::factory()->create([
            'name' => 'テスト管理者',
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => '一般スタッフ',
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertSee('一般スタッフ');
        $response->assertDontSee('テスト管理者');
    }

    /** @test */
    public function スタッフ別月次勤怠一覧へのリンクが表示される()
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertSee(
            '/admin/attendance/staff/' . $staff->id
        );
    }

    /** @test */
    public function 一般ユーザーはスタッフ一覧にアクセスできない()
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/staff/list');

        $response->assertStatus(403);
    }

    /** @test */
    public function 未ログインユーザーはスタッフ一覧にアクセスできない()
    {
        $response = $this->get('/admin/staff/list');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}