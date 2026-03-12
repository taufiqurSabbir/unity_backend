<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ManagerTenureController;
use App\Http\Controllers\Api\BoostController;
use App\Http\Controllers\Api\RuleController;
use App\Http\Controllers\Api\FineController;

/* |-------------------------------------------------------------------------- | API Routes - Unity Saving |-------------------------------------------------------------------------- */

// Public routes
Route::post('/login', [AuthController::class , 'login']);

// Protected routes (require auth)
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class , 'logout']);
    Route::get('/user', [AuthController::class , 'user']);
    Route::put('/user/profile', [AuthController::class , 'updateProfile']);
    Route::put('/user/password', [AuthController::class , 'changePassword']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class , 'index']);

    // Payments
    Route::get('/payments', [PaymentController::class , 'index']);
    Route::get('/payments/monthly-summary', [PaymentController::class , 'monthlySummary']);
    Route::get('/payments/my', [PaymentController::class , 'myPayments']);
    Route::post('/payments/collect', [PaymentController::class , 'collectPayment']);
    Route::post('/payments/mark-sent', [PaymentController::class , 'markAsSent']);
    Route::post('/payments/approve', [PaymentController::class , 'approvePayment']);
    Route::post('/payments/reject', [PaymentController::class , 'rejectPayment']);

    // Projects
    Route::get('/projects', [ProjectController::class , 'index']);
    Route::post('/projects', [ProjectController::class , 'store']);
    Route::get('/projects/{project}', [ProjectController::class , 'show']);
    Route::put('/projects/{project}', [ProjectController::class , 'update']);
    Route::post('/projects/{project}/expenses', [ProjectController::class , 'addExpense']);

    // Transactions
    Route::get('/transactions', [TransactionController::class , 'index']);
    Route::post('/transactions', [TransactionController::class , 'store']);

    // Members
    Route::get('/members', [MemberController::class , 'index']);
    Route::get('/members/new-dues', [MemberController::class , 'newMemberDues']);
    Route::post('/members', [MemberController::class , 'store']);
    Route::get('/members/{member}', [MemberController::class , 'show']);
    Route::get('/members/{member}/removal-summary', [MemberController::class , 'removalSummary']);
    Route::post('/members/{member}/remove', [MemberController::class , 'remove']);

    // Manager Tenures
    Route::get('/tenures', [ManagerTenureController::class , 'index']);
    Route::get('/tenures/{tenure}/report', [ManagerTenureController::class , 'report']);

    // Boosts
    Route::get('/boosts', [BoostController::class , 'index']);
    Route::post('/boosts', [BoostController::class , 'store']);
    Route::post('/boosts/mark-sent', [BoostController::class , 'markAsSent']);
    Route::post('/boosts/approve', [BoostController::class , 'approve']);
    Route::post('/boosts/reject', [BoostController::class , 'reject']);

    // Group Rules
    Route::get('/rules', [RuleController::class , 'index']);
    Route::post('/rules', [RuleController::class , 'store']);
    Route::put('/rules/{id}', [RuleController::class , 'update']);
    Route::delete('/rules/{id}', [RuleController::class , 'destroy']);

    // Fines
    Route::get('/fines', [FineController::class , 'index']);
    Route::get('/fine-rules', [FineController::class , 'rules']);
    Route::post('/fine-rules', [FineController::class , 'createRule']);
    Route::delete('/fine-rules/{id}', [FineController::class , 'deleteRule']);
    Route::post('/fines/check', [FineController::class , 'checkAndApply']);
    Route::post('/fines/{id}/pay', [FineController::class , 'payFine']);
});
