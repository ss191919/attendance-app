<?php

namespace Tests\Feature;

use Tests\TestCase;

class AttendanceAuthenticationTest extends TestCase
{
    public function test_guest_cannot_access_attendance_page(): void
    {
        $response = $this->get('/attendance');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_attendance_list(): void
    {
        $response = $this->get('/attendance/list');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_correction_request_list(): void
    {
        $response = $this->get('/stamp_correction_request/list');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_attendance_detail(): void
    {
        $response = $this->get('/attendance/1');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_correction_request_detail(): void
    {
        $response = $this->get('/application/1');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_submit_attendance(): void
    {
        $response = $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guest_cannot_submit_attendance_correction(): void
    {
        $response = $this->post('/attendance/1', [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'comment' => '勤怠時間の修正',
        ]);

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
