<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\WaitingListController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PropertyReviewController;
use App\Http\Controllers\Api\SystemNotificationController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

// AUTHENTICATION
Route::prefix('auth')->group(function () {
    Route::post('/google', [AuthController::class, 'googleLogin']);
});

// WEBHOOKS
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);

Route::middleware('auth:sanctum')->group(function () {
    // AUTHENTICATION
    Route::post('/logout', [AuthController::class, 'logout']);

    // USER
    Route::get('/profile', [UserController::class, 'show']);
    Route::patch('/profile', [UserController::class, 'update']);

    // FACILITY (Public Read)
    Route::get('/facilities', [FacilityController::class, 'index']);
    Route::get('/facilities/{facility}', [FacilityController::class, 'show']);

    // PROPERTY (Public Read)
    Route::get('/properties', [PropertyController::class, 'index']);
    Route::get('/properties/{property}', [PropertyController::class, 'show']);
    Route::get('/properties/{property}/reviews', [PropertyReviewController::class, 'propertyReviews']);

    // ADMIN ONLY ROUTES
    Route::middleware('role:admin')->group(function () {
        Route::post('/facilities', [FacilityController::class, 'store']);
        Route::patch('/facilities/{facility}', [FacilityController::class, 'update']);
        Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy']);

        Route::post('/properties', [PropertyController::class, 'store']);
        Route::patch('/properties/{property}', [PropertyController::class, 'update']);
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy']);

        // WAITING LIST ADMIN
        Route::patch('/waiting-lists/{waiting_list}', [WaitingListController::class, 'update']);

        // PROPERTY REVIEWS ADMIN
        Route::get('/property-reviews', [PropertyReviewController::class, 'index']);
        Route::get('/property-reviews/statistics', [PropertyReviewController::class, 'statistics']);

        // REPORTS ADMIN
        Route::get('/reports/statistics', [ReportController::class, 'statistics']);
        Route::get('/reports/annual-summary', [ReportController::class, 'annualSummary']);

        // SYSTEM NOTIFICATIONS ADMIN
        Route::post('/system-notifications', [SystemNotificationController::class, 'store']);
        Route::patch('/system-notifications/{system_notification}', [SystemNotificationController::class, 'update']);
        Route::delete('/system-notifications/{system_notification}', [SystemNotificationController::class, 'destroy']);
        Route::post('/system-notifications/{system_notification}/send', [SystemNotificationController::class, 'send']);

        // ACTIVITY LOGS ADMIN
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    });

    // RENTALS
    Route::get('/rentals', [RentalController::class, 'index']);
    Route::post('/rentals', [RentalController::class, 'store']);
    Route::get('/rentals/{rental}', [RentalController::class, 'show']);

    // WAITING LISTS
    Route::get('/waiting-lists', [WaitingListController::class, 'index']);
    Route::post('/waiting-lists', [WaitingListController::class, 'store']);
    Route::get('/waiting-lists/{waiting_list}', [WaitingListController::class, 'show']);
    Route::post('/waiting-lists/{waiting_list}/confirm', [WaitingListController::class, 'confirm']);
    Route::patch('/waiting-lists/{waiting_list}/cancel', [WaitingListController::class, 'cancel']);

    // BILLS
    Route::get('/bills', [BillController::class, 'index']);
    Route::get('/bills/{bill}', [BillController::class, 'show']);

    // PAYMENTS
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments/{payment}', [PaymentController::class, 'show']);

    // PROPERTY REVIEWS (USER ACTIONS)
    Route::post('/property-reviews', [PropertyReviewController::class, 'store']);
    Route::get('/property-reviews/{property_review}', [PropertyReviewController::class, 'show']);
    Route::patch('/property-reviews/{property_review}', [PropertyReviewController::class, 'update']);
    Route::delete('/property-reviews/{property_review}', [PropertyReviewController::class, 'destroy']);

    // SYSTEM NOTIFICATIONS
    Route::get('/system-notifications', [SystemNotificationController::class, 'index']);
    Route::get('/system-notifications/{system_notification}', [SystemNotificationController::class, 'show']);
});

