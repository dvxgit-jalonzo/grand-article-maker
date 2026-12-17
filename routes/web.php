<?php

use App\SongList;
use Illuminate\Support\Facades\Route;

Route::view('/', 'journal');

// Read on every request, so a new song plays without a new build.
Route::get('/songs', fn () => response()->json(SongList::in(public_path('music')))->header('Cache-Control', 'no-store'));
