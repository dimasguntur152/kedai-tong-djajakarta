<?php

use App\Http\Controllers\Api\AdminFileController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use Illuminate\Support\Facades\Route;

// Autentikasi khusus Admin (email & password)
Route::post('/login', [AuthController::class, 'login']);

// Akses baca menu untuk User & pengunjung (tanpa login)
Route::get('/menus', [MenuController::class, 'index']);
Route::get('/menus/{menu}', [MenuController::class, 'show']);

// Rute terautentikasi (Admin)
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/menus', [MenuController::class, 'store']);
    Route::match(['put', 'patch'], '/menus/{menu}', [MenuController::class, 'update']);
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);

    Route::get('/admin/dashboard', [AdminFileController::class, 'dashboard']);
    Route::get('/admin/files', [AdminFileController::class, 'index']);
    Route::post('/admin/files', [AdminFileController::class, 'store']);
    Route::delete('/admin/files', [AdminFileController::class, 'destroy']);
});
