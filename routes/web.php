<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'homepage');
Route::view('/erd', 'erd');
Route::view('/transformasi', 'transformasi-erd-ke-lrs');
Route::view('/lrs', 'lrs');
