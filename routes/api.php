<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\PropertyReviewController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SystemNotificationController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WaitingListController;
use App\Http\Controllers\Api\WhatsAppVerificationController;
use Illuminate\Support\Facades\Route;

// AUTHENTICATION (Google Sign-In Only)
Route::prefix('auth')->group(function () {
    Route::post('/google', [AuthController::class, 'googleLogin']);
});

// WEBHOOKS
Route::post('/payments/webhook', [PaymentController::class, 'webhook']);
Route::post('/whatsapp/webhook', [WhatsAppVerificationController::class, 'webhook']);

// PUBLIC ACCESSIBLE ROUTES (Before Login / Guest Visitors)
// FACILITY (Public Read)
Route::get('/facilities', [FacilityController::class, 'index']);
Route::get('/facilities/{facility}', [FacilityController::class, 'show']);

// PROPERTY (Public Read)
Route::get('/properties', [PropertyController::class, 'index']);
Route::get('/properties/{property}', [PropertyController::class, 'show']);
Route::get('/properties/{property}/reviews', [PropertyReviewController::class, 'propertyReviews']);

// GALLERY (Public Read)
Route::get('/galleries', [GalleryController::class, 'index']);
Route::get('/galleries/{gallery}', [GalleryController::class, 'show']);

// SETTINGS (Public Read)
Route::get('/settings', [SettingController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    // AUTHENTICATION
    Route::post('/logout', [AuthController::class, 'logout']);

    // USER
    Route::get('/profile', [UserController::class, 'show']);
    Route::patch('/profile', [UserController::class, 'update']);

    // WHATSAPP VERIFICATION (OPENWA)
    Route::get('/whatsapp-verification/status', [WhatsAppVerificationController::class, 'status']);
    Route::post('/whatsapp-verification/start', [WhatsAppVerificationController::class, 'start']);
    Route::post('/whatsapp-verification/check', [WhatsAppVerificationController::class, 'check']);
    Route::post('/whatsapp-verification/cancel', [WhatsAppVerificationController::class, 'cancel']);

    // SYSTEM NOTIFICATIONS (Static route before admin {system_notification} wildcard)
    Route::patch('/system-notifications/read-all', [SystemNotificationController::class, 'markAllAsRead']);

    // ADMIN ONLY ROUTES
    Route::middleware('role:admin')->group(function () {
        // FACILITIES ADMIN
        Route::post('/facilities', [FacilityController::class, 'store']);
        Route::patch('/facilities/{facility}', [FacilityController::class, 'update']);
        Route::delete('/facilities/{facility}', [FacilityController::class, 'destroy']);

        // PROPERTIES ADMIN
        Route::post('/properties', [PropertyController::class, 'store']);
        Route::patch('/properties/{property}', [PropertyController::class, 'update']);
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy']);

        // GALLERIES ADMIN
        Route::post('/galleries', [GalleryController::class, 'store']);
        Route::patch('/galleries/{gallery}', [GalleryController::class, 'update']);
        Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy']);

        // WAITING LIST ADMIN
        Route::patch('/waiting-lists/{waiting_list}', [WaitingListController::class, 'update']);
        Route::post('/waiting-lists/{waiting_list}/notify', [WaitingListController::class, 'notify']);
        Route::post('/waiting-lists/notify-all', [WaitingListController::class, 'notifyAll']);

        // BILLS REMINDER ADMIN
        Route::post('/bills/{bill}/remind', [BillController::class, 'remind']);

        // PROPERTY REVIEWS ADMIN
        Route::get('/property-reviews', [PropertyReviewController::class, 'index']);
        Route::get('/property-reviews/statistics', [PropertyReviewController::class, 'statistics']);

        // REPORTS ADMIN
        Route::get('/reports/statistics', [ReportController::class, 'statistics']);
        Route::get('/reports/annual-summary', [ReportController::class, 'annualSummary']);
        Route::get('/reports/export/csv', [ReportController::class, 'exportCsv']);

        // PAYMENTS EXPORT ADMIN
        Route::get('/payments/export/csv', [PaymentController::class, 'exportCsv']);

        // RENTALS TERMINATE ADMIN
        Route::post('/rentals/{rental}/terminate', [RentalController::class, 'terminate']);

        // SYSTEM NOTIFICATIONS ADMIN
        Route::post('/system-notifications', [SystemNotificationController::class, 'store']);
        Route::patch('/system-notifications/{system_notification}', [SystemNotificationController::class, 'update']);
        Route::delete('/system-notifications/{system_notification}', [SystemNotificationController::class, 'destroy']);
        Route::post('/system-notifications/{system_notification}/send', [SystemNotificationController::class, 'send']);

        // SETTINGS ADMIN
        Route::patch('/settings', [SettingController::class, 'update']);
        Route::get('/settings/whatsapp-status', [SettingController::class, 'checkWhatsAppStatus']);
        Route::post('/settings/whatsapp-test', [SettingController::class, 'testWhatsApp']);

        // ACTIVITY LOGS ADMIN
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    });

    // RENTALS
    Route::get('/rentals', [RentalController::class, 'index']);
    Route::post('/rentals', [RentalController::class, 'store']);
    Route::get('/rentals/{rental}', [RentalController::class, 'show']);
    Route::patch('/rentals/{rental}/cancel', [RentalController::class, 'cancel']);
    Route::post('/rentals/{rental}/generate-next-bill', [RentalController::class, 'generateNextBill']);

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
    Route::post('/payments/{payment}/sync', [PaymentController::class, 'sync']);
    Route::post('/payments/{payment}/simulate', [PaymentController::class, 'simulate']);
    Route::get('/payments/{payment}/invoice', [PaymentController::class, 'invoice']);

    // PROPERTY REVIEWS (USER ACTIONS)
    Route::post('/property-reviews', [PropertyReviewController::class, 'store']);
    Route::get('/property-reviews/{property_review}', [PropertyReviewController::class, 'show']);
    Route::patch('/property-reviews/{property_review}', [PropertyReviewController::class, 'update']);
    Route::delete('/property-reviews/{property_review}', [PropertyReviewController::class, 'destroy']);

    // SYSTEM NOTIFICATIONS
    Route::get('/system-notifications', [SystemNotificationController::class, 'index']);
    Route::get('/system-notifications/{system_notification}', [SystemNotificationController::class, 'show']);
    Route::patch('/system-notifications/{system_notification}/read', [SystemNotificationController::class, 'markAsRead']);
});
