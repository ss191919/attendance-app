<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_logout(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_general_user_cannot_use_admin_logout(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->post('/admin/logout');

        $response->assertForbidden();
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_is_redirected_from_admin_logout(): void
    {
        $response = $this->post('/admin/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
