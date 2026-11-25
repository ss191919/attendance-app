<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_staff_monthly_attendance_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'テストスタッフ',
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertViewIs('admin.staff-attendance-list');
        $response->assertSee('テストスタッフさんの勤怠');
    }

    public function test_displays_selected_staff_attendance(): void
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
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertSee('09:00');
        $response->assertSee('18:00');
    }

    public function test_does_not_display_other_staff_attendance(): void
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
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertDontSee('10:15');
        $response->assertDontSee('19:45');
    }

    public function test_provides_previous_and_next_month_values(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$staff->id.'?date=2026-10');

        $response->assertStatus(200);
        $response->assertViewHas('previousMonth', '2026-09');
        $response->assertViewHas('nextMonth', '2026-11');
        $response->assertSee('2026/10');
    }

    public function test_nonexistent_staff_returns_404(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/999999');

        $response->assertStatus(404);
    }

    public function test_admin_account_attendance_list_returns_404(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$admin->id);

        $response->assertStatus(404);
    }

    public function test_invalid_month_returns_validation_error(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/staff/'.$staff->id.'?date=invalid');

        $response->assertSessionHasErrors('date');
    }

    public function test_general_user_cannot_access_staff_monthly_attendance_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/attendance/staff/'.$staff->id);

        $response->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->get('/admin/attendance/staff/'.$staff->id);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}
