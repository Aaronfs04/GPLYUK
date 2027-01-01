<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manager\AttendanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Volunteer\VolunteerApplicationController;
use App\Http\Controllers\Volunteer\VolunteerDashboardController;
use Illuminate\Support\Facades\Route;

// Dynamic role dashboard entrypoint
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Manager DPI Routes (GPL-67, 82, 94, 97)
Route::middleware(['auth', 'verified', 'role:admin,ketua,sekretaris,bendahara'])->group(function () {
    Route::get('/portal/presensi', [AttendanceController::class, 'index'])->name('attendance.portal');
    Route::post('/portal/presensi/toggle', [AttendanceController::class, 'toggle'])->name('attendance.toggle');

    Route::get('/manager/dashboard', fn () => redirect()->route('attendance.portal'))->name('manager.dashboard');
});

// Volunteer Routes (GPL-67, 81, 93, 109)
Route::middleware(['auth', 'verified', 'role:volunteer'])->group(function () {
    Route::get('/dashboard/relawan', [VolunteerDashboardController::class, 'index'])->name('volunteer.dashboard');

    Route::get('/volunteer/dashboard', fn () => redirect()->route('volunteer.dashboard'))->name('volunteer.dashboard.alias');
});

// Calon Relawan / Pending Routes (GPL-67, 70, 115)
Route::middleware(['auth', 'verified', 'role:pending'])->group(function () {
    Route::get('/daftar-relawan', [VolunteerApplicationController::class, 'index'])->name('volunteer.apply');
    Route::post('/daftar-relawan', [VolunteerApplicationController::class, 'store'])->name('volunteer.apply.store');

    Route::get('/pending-approval', fn () => redirect()->route('volunteer.apply'))->name('pending.approval');
});

// Shared Authenticated Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Mark in-app notification as read (Anti-IDOR)
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});
