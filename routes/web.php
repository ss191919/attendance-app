<?php

use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\Admin\AdminAttendanceCorrectionRequestController;
use App\Http\Controllers\Admin\AdminAttendanceUpdateController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceCorrectionController;
use App\Http\Controllers\AttendanceCorrectionRequestController;
use App\Http\Requests\AttendanceCorrectionRequest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application.
|
*/

Route::get('/', function () {
    return redirect('/login');
});

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');

    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
        ->name('attendance.show');

    Route::post('/attendance/{id}', function (AttendanceCorrectionRequest $request, int $id) {
        if ($request->user()->admin_status) {
            return app(
                AdminAttendanceUpdateController::class
            )->update($request, $id);
        }

        return app(AttendanceCorrectionController::class)->store($request, $id);
    })->name('attendance.correction.store');

    Route::get('/stamp_correction_request/list', function () {
        if (auth()->user()->admin_status) {
            return app(AdminAttendanceCorrectionRequestController::class)->index();
        }

        return app(AttendanceCorrectionRequestController::class)->index(request());
    })->name('correction.requests.index');

    Route::get('/application/{id}', [AttendanceCorrectionRequestController::class, 'show'])
        ->name('correction.requests.show');
});

// 管理者ログイン
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class, 'create'])
        ->name('admin.login');

    Route::post('/admin/login', [AdminAuthController::class, 'store'])
        ->name('admin.login.store');
});

// 管理者専用ルート
Route::middleware(['auth', 'admin'])->group(function () {
    // 管理者ログアウト
    Route::post('/admin/logout', [AdminAuthController::class, 'destroy'])
        ->name('admin.logout');

    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'index'])
        ->name('admin.attendance.list');

    // スタッフ一覧
    Route::get('/admin/staff/list', [StaffController::class, 'index'])
        ->name('admin.staff.list');

    // スタッフ別月次勤怠一覧
    Route::get('/admin/attendance/staff/{id}', [StaffController::class, 'show'])
        ->name('admin.attendance.staff.show');

    // 管理者の修正申請詳細
    Route::get(
        '/stamp_correction_request/approve/{id}',
        [AdminAttendanceCorrectionRequestController::class, 'show']
    )->name('admin.correction.requests.show');

    Route::post('/stamp_correction_request/approve/{id}', [AdminAttendanceCorrectionRequestController::class, 'approve'])
        ->name('admin.correction.requests.approve');
});
