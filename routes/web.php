<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\OrgMemberController;
use App\Http\Controllers\Admin\RecruitmentController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manager\AttendanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicArticleController;
use App\Http\Controllers\PublicDonationController;
use App\Http\Controllers\PublicEventController;
use App\Http\Controllers\PublicGalleryController;
use App\Http\Controllers\PublicOrgStructureController;
use App\Http\Controllers\Volunteer\VolunteerApplicationController;
use App\Http\Controllers\Volunteer\VolunteerDashboardController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [PublicEventController::class, 'landing'])->name('home');
Route::get('/tentang-kami', fn () => Inertia::render('Public/AboutUs'))->name('about');

// Public Event Catalog & Registration (GPL-86, 92, 102, 107, 108, 121)
Route::get('/kegiatan', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/kegiatan/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::post('/kegiatan/{event:slug}/daftar', [PublicEventController::class, 'register'])->name('events.register');

// Public Dynamic Org Structure (GPL-68, 114, 119)
Route::get('/struktur-organisasi', [PublicOrgStructureController::class, 'index'])->name('org-structure.index');

// Public Articles & Paper Reader (GPL-103, 112, 118)
Route::get('/artikel', [PublicArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{article:slug}', [PublicArticleController::class, 'show'])->name('articles.show');

// Public Gallery Archive (GPL-126, 127)
Route::get('/galeri', [PublicGalleryController::class, 'index'])->name('gallery.index');

// Public Program Donations & Paid Event Tickets (GPL-129, 131)
Route::get('/donasi', [PublicDonationController::class, 'index'])->name('donations.index');
Route::post('/donasi', [PublicDonationController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('donations.store');

// Dynamic role dashboard entrypoint
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Admin Routes (GPL-67, 100, 105, 106, 111) - Stealth Protected
Route::middleware(['role:admin', 'verified'])->group(function () {
    // Event Management (GPL-105, 123)
    Route::get('/admin/kegiatan', [EventController::class, 'index'])->name('admin.events.index');
    Route::post('/admin/kegiatan', [EventController::class, 'store'])->name('admin.events.store');
    Route::put('/admin/kegiatan/{event}', [EventController::class, 'update'])->name('admin.events.update');
    Route::delete('/admin/kegiatan/{event}', [EventController::class, 'destroy'])->name('admin.events.destroy');

    // Registrant Management & Guest Approval (GPL-106, 123)
    Route::get('/admin/kegiatan/{event}/pendaftar', [EventController::class, 'registrants'])->name('admin.events.registrants');
    Route::patch('/admin/kegiatan/{event}/pendaftar/{registration}/accept', [EventController::class, 'acceptRegistrant'])->name('admin.events.registrants.accept');
    Route::patch('/admin/kegiatan/{event}/pendaftar/{registration}/reject', [EventController::class, 'rejectRegistrant'])->name('admin.events.registrants.reject');

    // Event Report Export (GPL-98, 123)
    Route::get('/admin/kegiatan/{event}/export', [EventController::class, 'export'])->name('admin.events.export');

    Route::get('/admin/dashboard', function () {
        return redirect()->route('admin.events.index');
    })->name('admin.dashboard');

    // User Management (GPL-111, 117, 125)
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users/managers', [UserController::class, 'storeManager'])->name('admin.users.managers.store');
    Route::patch('/admin/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle-active');

    // Recruitment Management (GPL-71, 116, 124)
    Route::get('/admin/rekrutmen', [RecruitmentController::class, 'index'])->name('admin.recruitment.index');
    Route::patch('/admin/rekrutmen/{application}/decision', [RecruitmentController::class, 'decision'])->name('admin.recruitment.decision');

    // CMS Org Members (GPL-68, 113, 125)
    Route::get('/admin/cms/org-members', [OrgMemberController::class, 'index'])->name('admin.org-members.index');
    Route::post('/admin/cms/org-members', [OrgMemberController::class, 'store'])->name('admin.org-members.store');
    Route::put('/admin/cms/org-members/{orgMember}', [OrgMemberController::class, 'update'])->name('admin.org-members.update');
    Route::delete('/admin/cms/org-members/{orgMember}', [OrgMemberController::class, 'destroy'])->name('admin.org-members.destroy');

    // CMS Articles & Papers (GPL-112, 113, 125)
    Route::get('/admin/cms/articles', [ArticleController::class, 'index'])->name('admin.articles.index');
    Route::post('/admin/cms/articles', [ArticleController::class, 'store'])->name('admin.articles.store');
    Route::put('/admin/cms/articles/{article}', [ArticleController::class, 'update'])->name('admin.articles.update');
    Route::delete('/admin/cms/articles/{article}', [ArticleController::class, 'destroy'])->name('admin.articles.destroy');

    // CMS Gallery Documentation (GPL-126, 127)
    Route::get('/admin/cms/galleries', [GalleryController::class, 'index'])->name('admin.galleries.index');
    Route::post('/admin/cms/galleries', [GalleryController::class, 'store'])->name('admin.galleries.store');
    Route::put('/admin/cms/galleries/{photo}', [GalleryController::class, 'update'])->name('admin.galleries.update');
    Route::delete('/admin/cms/galleries/{photo}', [GalleryController::class, 'destroy'])->name('admin.galleries.destroy');

    // Transaction Verification, QRIS Settings & Financial Export (GPL-130, 131)
    Route::get('/admin/transaksi', [TransactionController::class, 'index'])->name('admin.transactions.index');
    Route::patch('/admin/transaksi/{donation}/verify', [TransactionController::class, 'verify'])->name('admin.transactions.verify');
    Route::post('/admin/transaksi/settings', [TransactionController::class, 'updateSettings'])->name('admin.transactions.settings.update');
    Route::get('/admin/transaksi/export', [TransactionController::class, 'export'])->name('admin.transactions.export');
});

// CV URL and Temporary Signed Stream (GPL-71 - Accessible by Admin or Applicant)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/rekrutmen/{application}/cv-url', [RecruitmentController::class, 'cvUrl'])->name('admin.recruitment.cv-url');
    Route::get('/admin/rekrutmen/{application}/cv-stream', [RecruitmentController::class, 'streamCv'])
        ->name('admin.recruitment.cv-stream')
        ->middleware('signed');

    // Transfer Proof URL and Temporary Signed Stream (GPL-130 - Accessible by Admin or Owner)
    Route::get('/admin/transaksi/{donation}/proof-url', [TransactionController::class, 'proofUrl'])->name('admin.transactions.proof-url');
    Route::get('/admin/transaksi/{donation}/proof-stream', [TransactionController::class, 'streamProof'])
        ->name('admin.transactions.proof-stream')
        ->middleware('signed');
});

// Manager DPI Routes (GPL-67, 82, 94, 97)
Route::middleware(['auth', 'verified', 'role:admin,ketua,sekretaris,bendahara'])->group(function () {
    Route::get('/portal/presensi', [AttendanceController::class, 'index'])->name('attendance.portal');
    Route::post('/portal/presensi/toggle', [AttendanceController::class, 'toggle'])->name('attendance.toggle');

    Route::get('/manager/dashboard', function () {
        return redirect()->route('attendance.portal');
    })->name('manager.dashboard');
});

// Volunteer Routes (GPL-67, 81, 93, 109)
Route::middleware(['auth', 'verified', 'role:volunteer'])->group(function () {
    Route::get('/dashboard/relawan', [VolunteerDashboardController::class, 'index'])->name('volunteer.dashboard');

    Route::get('/volunteer/dashboard', function () {
        return redirect()->route('volunteer.dashboard');
    })->name('volunteer.dashboard.alias');
});

// Calon Relawan / Pending Routes (GPL-67, 70, 115)
Route::middleware(['auth', 'verified', 'role:pending'])->group(function () {
    Route::get('/daftar-relawan', [VolunteerApplicationController::class, 'index'])->name('volunteer.apply');
    Route::post('/daftar-relawan', [VolunteerApplicationController::class, 'store'])->name('volunteer.apply.store');

    Route::get('/pending-approval', function () {
        return redirect()->route('volunteer.apply');
    })->name('pending.approval');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
