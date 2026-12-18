<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\MemberOnly;
use App\SongList;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(MemberOnly::class)->group(function () {
    Route::get('/', fn () => view('journal', ['member' => request()->attributes->get('member')]));
    Route::post('/downloads', [DownloadController::class, 'store'])->middleware('throttle:60,1');
    Route::get('/pages', [PageController::class, 'index']);
    Route::post('/pages', [PageController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/pages/{page}/image', [PageController::class, 'image'])->name('pages.image');
    Route::get('/pages/{page}/thumb', [PageController::class, 'thumb'])->name('pages.thumb');
    Route::delete('/pages/{page}', [PageController::class, 'destroy']);
    // Read on every request, so a new song plays without a new build.
    Route::get('/songs', fn () => response()->json(SongList::in(public_path('music')))->header('Cache-Control', 'no-store'));
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(AdminOnly::class)->group(function () {
        Route::redirect('/', '/admin/report');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
        Route::get('/report', [AdminController::class, 'report'])->name('report');
        Route::get('/members', [AdminController::class, 'members'])->name('members');
        Route::post('/members', [AdminController::class, 'addMembers']);
        Route::delete('/members/{member}', [AdminController::class, 'removeMember'])->name('members.remove');
    });
});
