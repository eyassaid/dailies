<?php

use App\Http\Controllers\Api\Admin\AdminVerificationController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Bill\BillController;
use App\Http\Controllers\Api\Diary\DiaryEntryController;
use App\Http\Controllers\Api\Expense\ExpenseController;
use App\Http\Controllers\Api\Goal\GoalController;
use App\Http\Controllers\Api\Learning\LearningCategoryController;
use App\Http\Controllers\Api\Learning\LearningController;
use App\Http\Controllers\Api\Summary\SummaryController;
use App\Http\Controllers\Api\Tag\TagController;
use App\Http\Controllers\Api\Task\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // Admins finish signing in with a code sent by email. The third throttle argument gives each
    // route its own bucket, so failed logins don't use up the attempts for entering the code.
    Route::post('login/verify', [AuthController::class, 'verifyLogin'])->middleware('throttle:5,1,login-verify');
    Route::post('login/resend', [AuthController::class, 'resendLoginCode'])->middleware('throttle:3,1,login-resend');

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:api')->group(function () {
    Route::apiResource('tags', TagController::class)->except('show');
    Route::apiResource('diary-entries', DiaryEntryController::class)->parameters(['diary-entries' => 'entry']);
    Route::apiResource('goals', GoalController::class);
    Route::put('goals/{goal}/progress', [GoalController::class, 'updateProgress'])->name('goals.progress');
    Route::apiResource('bills', BillController::class);
    Route::apiResource('expenses', ExpenseController::class)->except('show');
    Route::apiResource('tasks', TaskController::class)->except('show');
    Route::apiResource('learnings', LearningController::class);
    Route::apiResource('learning-categories', LearningCategoryController::class)
        ->except('show')
        ->parameters(['learning-categories' => 'category']);
    Route::get('summary', [SummaryController::class, 'show'])->name('summary.show');
    Route::get('bills/{bill}/image', [BillController::class, 'image'])->name('bills.image');

    // Admin: approve accounts for bills and change their storage limits
    // The Users page also needs an emailed code, which unlocks it for 15 minutes in this session
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('verification', [AdminVerificationController::class, 'show'])->name('verification.show');
        Route::post('verification/send', [AdminVerificationController::class, 'send'])
            ->middleware('throttle:3,1,admin-code-send')->name('verification.send');
        Route::post('verification/verify', [AdminVerificationController::class, 'verify'])
            ->middleware('throttle:5,1,admin-code-verify')->name('verification.verify');

        Route::middleware('admin.verified')->group(function () {
            Route::apiResource('users', AdminUserController::class)->only(['index', 'update']);
        });
    });
});
