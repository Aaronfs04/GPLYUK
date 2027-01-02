<?php

use App\Http\Controllers\Admin\Cms\ArticleController;
use App\Http\Controllers\Admin\Cms\GalleryController;
use App\Http\Controllers\Admin\Cms\OrgMemberController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\GamificationController;
use App\Http\Controllers\Admin\RecruitmentController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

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

    Route::get('/admin/dashboard', fn () => redirect()->route('admin.events.index'))->name('admin.dashboard');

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

    // Gamification, Master Badges & Volunteer Analytics (GPL-132..136)
    Route::get('/admin/gamifikasi', [GamificationController::class, 'index'])->name('admin.gamification.index');
    Route::post('/admin/gamifikasi/badges', [GamificationController::class, 'store'])->name('admin.gamification.badges.store');
    Route::put('/admin/gamifikasi/badges/{badge}', [GamificationController::class, 'update'])->name('admin.gamification.badges.update');
    Route::delete('/admin/gamifikasi/badges/{badge}', [GamificationController::class, 'destroy'])->name('admin.gamification.badges.destroy');
    Route::post('/admin/gamifikasi/award', [GamificationController::class, 'awardManual'])->name('admin.gamification.award');
});

// Shared Authenticated Pre-Signed Private Asset Routes (Admin or Owner Anti-IDOR)
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/rekrutmen/{application}/cv-url', [RecruitmentController::class, 'cvUrl'])->name('admin.recruitment.cv-url');
    Route::get('/admin/rekrutmen/{application}/cv-stream', [RecruitmentController::class, 'streamCv'])
        ->name('admin.recruitment.cv-stream')
        ->middleware('signed');

    Route::get('/admin/transaksi/{donation}/proof-url', [TransactionController::class, 'proofUrl'])->name('admin.transactions.proof-url');
    Route::get('/admin/transaksi/{donation}/proof-stream', [TransactionController::class, 'streamProof'])
        ->name('admin.transactions.proof-stream')
        ->middleware('signed');
});
