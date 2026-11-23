<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Cmf\DocumentController;
use App\Http\Controllers\MasterAnggotaController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'authenticate'])
        ->name('login.authenticate');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/entry-form', '/documents/cr/create')->name('entry-form');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [LogoutController::class, 'logout'])
        ->name('logout');

    Route::get('/documents', [DocumentController::class, 'all'])
        ->name('documents.home');
    Route::get('/documents/all', [DocumentController::class, 'all'])
        ->name('documents.all');
    Route::get('/documents/{type}', [DocumentController::class, 'index'])
        ->name('documents.module.index');
    Route::get('/documents/{type}/create', [DocumentController::class, 'create'])
        ->name('documents.module.create');
    Route::post('/documents/{type}', [DocumentController::class, 'store'])
        ->name('documents.module.store');
    Route::get('/documents/{type}/{id}', [DocumentController::class, 'show'])
        ->name('documents.module.show');
    Route::get('/documents/{type}/{id}/print', [DocumentController::class, 'printDocument'])
        ->name('documents.module.print');
    Route::get('/documents/{type}/{id}/export.xlsx', [DocumentController::class, 'exportWorkbook'])
        ->name('documents.module.export');
    Route::get('/documents/{type}/{id}/edit', [DocumentController::class, 'edit'])
        ->name('documents.module.edit');
    Route::put('/documents/{type}/{id}', [DocumentController::class, 'update'])
        ->name('documents.module.update');
    Route::delete('/documents/{type}/{id}', [DocumentController::class, 'destroy'])
        ->name('documents.module.destroy');

    Route::middleware('admin')->group(function () {
        Route::get('/master-anggota', [MasterAnggotaController::class, 'index'])->name('members.index');
        Route::get('/master-anggota/create', [MasterAnggotaController::class, 'create'])->name('members.create');
        Route::post('/master-anggota', [MasterAnggotaController::class, 'store'])->name('members.store');
        Route::get('/master-anggota/{id}', [MasterAnggotaController::class, 'show'])->name('members.show');
        Route::get('/master-anggota/{id}/edit', [MasterAnggotaController::class, 'edit'])->name('members.edit');
        Route::put('/master-anggota/{id}', [MasterAnggotaController::class, 'update'])->name('members.update');
        Route::delete('/master-anggota/{id}', [MasterAnggotaController::class, 'destroy'])->name('members.destroy');
    });
});

Route::redirect('/', '/dashboard');
