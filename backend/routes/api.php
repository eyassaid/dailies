<?php

use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Bill\BillController;
use App\Http\Controllers\Api\Diary\DiaryEntryController;
use App\Http\Controllers\Api\Expense\ExpenseController;
use App\Http\Controllers\Api\Goal\GoalController;
use App\Http\Controllers\Api\Notification\NotificationController;
use App\Http\Controllers\Api\Notification\PushSubscriptionController;
use App\Http\Controllers\Api\Notification\ReminderSettingsController;
use App\Http\Controllers\Api\Summary\SummaryController;
use App\Http\Controllers\Api\Tag\TagController;
use App\Http\Controllers\Api\Task\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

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
    Route::get('summary', [SummaryController::class, 'show'])->name('summary.show');
    Route::get('bills/{bill}/image', [BillController::class, 'image'])->name('bills.image');

    // Daily goal reminders: settings, this browser's push subscription, and the in-app list
    Route::get('reminder-settings', [ReminderSettingsController::class, 'show'])->name('reminder-settings.show');
    Route::put('reminder-settings', [ReminderSettingsController::class, 'update'])->name('reminder-settings.update');
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::apiResource('notifications', NotificationController::class)->only(['index', 'update']);

    // Admin: approve accounts for bills and change their storage limits
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::apiResource('users', AdminUserController::class)->only(['index', 'update']);
    });
});
