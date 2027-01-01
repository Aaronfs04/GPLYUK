<?php

use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\OrgStructureController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [EventController::class, 'landing'])->name('home');
Route::get('/tentang-kami', fn () => Inertia::render('Public/AboutUs'))->name('about');

// Public Event Catalog & Registration (GPL-86, 92, 102, 107, 108, 121)
Route::get('/kegiatan', [EventController::class, 'index'])->name('events.index');
Route::get('/kegiatan/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/kegiatan/{event:slug}/daftar', [EventController::class, 'register'])->name('events.register');

// Public Dynamic Org Structure (GPL-68, 114, 119)
Route::get('/struktur-organisasi', [OrgStructureController::class, 'index'])->name('org-structure.index');

// Public Articles & Paper Reader (GPL-103, 112, 118)
Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

// Public Gallery Archive (GPL-126, 127)
Route::get('/galeri', [GalleryController::class, 'index'])->name('gallery.index');

// Public Program Donations & Paid Event Tickets (GPL-129, 131)
Route::get('/donasi', [DonationController::class, 'index'])->name('donations.index');
Route::post('/donasi', [DonationController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('donations.store');
