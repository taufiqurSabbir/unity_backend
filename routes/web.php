<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminTenureController;
use App\Http\Controllers\Admin\AdminImportController;

/* |-------------------------------------------------------------------------- | Web Routes |-------------------------------------------------------------------------- */

Route::get('/', fn() => redirect()->route('admin.login'));

// Admin Auth
Route::get('/admin/login', [AdminAuthController::class , 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class , 'login']);
Route::post('/admin/logout', [AdminAuthController::class , 'logout'])->name('admin.logout');

// Admin Panel (protected)
Route::prefix('admin')->name('admin.')->middleware(['auth', \App\Http\Middleware\IsAdmin::class])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class , 'index'])->name('dashboard');

    // Members
    Route::get('/members', [AdminMemberController::class , 'index'])->name('members.index');
    Route::get('/members/create', [AdminMemberController::class , 'create'])->name('members.create');
    Route::post('/members', [AdminMemberController::class , 'store'])->name('members.store');
    Route::get('/members/{member}/edit', [AdminMemberController::class , 'edit'])->name('members.edit');
    Route::put('/members/{member}', [AdminMemberController::class , 'update'])->name('members.update');
    Route::post('/members/{member}/toggle-status', [AdminMemberController::class , 'toggleStatus'])->name('members.toggle-status');
    Route::get('/members/{member}/remove', [AdminMemberController::class , 'showRemove'])->name('members.remove');
    Route::post('/members/{member}/remove', [AdminMemberController::class , 'processRemove'])->name('members.process-remove');

    // Manager Tenures
    Route::get('/tenures', [AdminTenureController::class , 'index'])->name('tenures.index');
    Route::post('/tenures/assign', [AdminTenureController::class , 'assign'])->name('tenures.assign');
    Route::post('/tenures/{tenure}/end', [AdminTenureController::class , 'endTenure'])->name('tenures.end');
    Route::get('/tenures/{tenure}/report', [AdminTenureController::class , 'report'])->name('tenures.report');

    // Data Import
    Route::get('/import', [AdminImportController::class , 'index'])->name('import.index');
    Route::get('/import/template/{type}', [AdminImportController::class , 'downloadTemplate'])->name('import.template');
    Route::post('/import', [AdminImportController::class , 'import'])->name('import.process');
});
