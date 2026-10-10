<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $today = now();

        $formattedDate = $today->locale('ja')->isoFormat('YYYY年M月D日(ddd)');
        $formattedTime = $today->format('H:i');

        $user->attendance_status = '勤務外';

        return view('user.attendance-register', compact(
            'user',
            'formattedDate',
            'formattedTime'
        ));
    }
}
