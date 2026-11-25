<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_staff_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-list');
    }

    public function test_displays_staff_names_and_email_addresses(): void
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

    public function test_admin_accounts_are_not_displayed_in_staff_list(): void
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

    public function test_displays_staff_monthly_attendance_links(): void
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
            '/admin/attendance/staff/'.$staff->id
        );
    }

    public function test_general_user_cannot_access_staff_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/staff/list');

        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_from_staff_list(): void
    {
        $response = $this->get('/admin/staff/list');

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}
