<?php

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRequestController;
use App\Http\Controllers\StaffController;

// ==== 一般ユーザー専用 ====
Route::middleware(['auth'])->group(function () {

    // 認証案内画面
    Route::get('/email/verify', fn() => view('auth.verify-email'))->name('verification.notice');

    // 認証メール再送
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back();
    })->middleware(['throttle:6,1'])->name('verification.send');

    // 認証リンククリック後
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->route('attendance.index')->with('status', 'verification-success');
    })->middleware(['signed'])->name('verification.verify');

    // ==== メール認証済みの一般ユーザー ====
    Route::middleware(['verified'])->group(function () {

        // 勤怠登録
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');

        // 勤怠登録_打刻
        Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
        Route::post('/attendance/break-start', [AttendanceController::class, 'breakStart'])->name('attendance.break-start');
        Route::post('/attendance/break-end', [AttendanceController::class, 'breakEnd'])->name('attendance.break-end');

        // 勤怠一覧
        Route::get('/attendance/list', [AttendanceController::class, 'list'])->name('attendance.list');

        // 勤怠詳細
        Route::get('/attendance/detail/{id}', [AttendanceController::class, 'detail'])->name('attendance.detail');

        // 勤怠詳細_修正
        Route::patch('/attendance/detail/{id}', [AttendanceController::class, 'update'])->name('attendance.update');

        // 申請一覧
        Route::get('/stamp_correction_request/list', [AttendanceRequestController::class, 'index'])->name('request.list');
    });
});


// ログイン（管理者）
Route::get('/admin/login', fn() => view('admin.login'))->name('admin.login');

// ==== 管理者専用 ====
Route::middleware(['auth', 'admin'])->group(function () {

    // 勤怠一覧
    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'adminList'])->name('admin.attendance.list');

    // 勤怠詳細
    Route::get('/admin/attendance/{id}', [AdminAttendanceController::class, 'adminDetail'])->name('admin.attendance.detail');

    // 管理者勤怠詳細_修正
    Route::patch('/admin/attendance/{id}', [AdminAttendanceController::class, 'adminUpdate'])
    ->name('admin.attendance.update');

    // スタッフ一覧
    Route::get('/admin/staff/list', [StaffController::class, 'list'])->name('staff.list');

    // スタッフ別勤怠一覧
    Route::get('/admin/attendance/staff/{id}', [StaffController::class, 'staffList'])->name('staff.attendance');

    // スタッフ別勤怠一覧_CSV出力
    Route::get('/admin/attendance/staff/{id}/export', [StaffController::class, 'exportCsv'])->name('staff.export');

    // 申請一覧
    Route::get('/stamp_correction_request/approve/{attendance_correct_request_id}', [AttendanceRequestController::class, 'approve'])->name('request.approve');

    // 修正申請承認
    Route::post('/stamp_correction_request/approve/{attendance_correct_request_id}', [AttendanceRequestController::class, 'handleApprove'])->name('request.approve.handle');
});