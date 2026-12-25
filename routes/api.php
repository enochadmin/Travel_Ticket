<?php

use App\Http\Controllers\Api\MobileAdminImpersonationController;
use App\Http\Controllers\Api\MobileAdminRegistrationController;
use App\Http\Controllers\Api\MobileAdminSessionController;
use App\Http\Controllers\Api\MobileAdminUserController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileDashboardController;
use App\Http\Controllers\Api\MobileNotificationController;
use App\Http\Controllers\Api\MobileReceptionController;
use App\Http\Controllers\Api\MobileTravelRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/app-version', [MobileAuthController::class, 'appVersion']);
Route::post('/login', [MobileAuthController::class, 'login']);
Route::post('/logout', [MobileAuthController::class, 'logout']);
Route::get('/me', [MobileAuthController::class, 'me']);
Route::post('/change-password', [MobileAuthController::class, 'changePassword']);

Route::get('/dashboard', [MobileDashboardController::class, 'index']);
Route::get('/reports/projects', [MobileDashboardController::class, 'projectReport']);

Route::get('/projects', [MobileTravelRequestController::class, 'projects']);
Route::get('/cities', [MobileTravelRequestController::class, 'cities']);

Route::get('/travel-requests', [MobileTravelRequestController::class, 'index']);
Route::post('/travel-requests', [MobileTravelRequestController::class, 'store']);
Route::get('/travel-requests/{travelRequest}', [MobileTravelRequestController::class, 'show']);
Route::match(['put', 'patch'], '/travel-requests/{travelRequest}', [MobileTravelRequestController::class, 'update']);
Route::delete('/travel-requests/{travelRequest}', [MobileTravelRequestController::class, 'destroy']);
Route::patch('/travel-requests/{travelRequest}/approve', [MobileTravelRequestController::class, 'approve']);
Route::patch('/travel-requests/{travelRequest}/reject', [MobileTravelRequestController::class, 'reject']);

Route::prefix('reception')->group(function () {
    Route::get('/tickets', [MobileReceptionController::class, 'index']);
    Route::get('/tickets/{ticket}', [MobileReceptionController::class, 'show']);
    Route::post('/tickets/process', [MobileReceptionController::class, 'process']);
    Route::post('/tickets/{ticket}/book', [MobileReceptionController::class, 'book']);
    Route::post('/tickets/{ticket}/reject', [MobileReceptionController::class, 'reject']);
});

Route::prefix('notifications')->group(function () {
    Route::get('/', [MobileNotificationController::class, 'index']);
    Route::post('/mark-all-read', [MobileNotificationController::class, 'markAllRead']);
    Route::post('/{id}/read', [MobileNotificationController::class, 'read']);
});

Route::prefix('admin')->group(function () {
    Route::get('/users/meta', [MobileAdminUserController::class, 'meta']);
    Route::get('/users', [MobileAdminUserController::class, 'index']);
    Route::post('/users', [MobileAdminUserController::class, 'store']);
    Route::get('/users/{user}', [MobileAdminUserController::class, 'show']);
    Route::match(['put', 'patch'], '/users/{user}', [MobileAdminUserController::class, 'update']);
    Route::delete('/users/{user}', [MobileAdminUserController::class, 'destroy']);

    Route::get('/registrations', [MobileAdminRegistrationController::class, 'index']);
    Route::post('/registrations/{userRegistration}/approve', [MobileAdminRegistrationController::class, 'approve']);
    Route::post('/registrations/{userRegistration}/approve-with-project', [MobileAdminRegistrationController::class, 'approveWithProject']);
    Route::post('/registrations/{userRegistration}/reject', [MobileAdminRegistrationController::class, 'reject']);

    Route::get('/sessions', [MobileAdminSessionController::class, 'index']);
    Route::post('/sessions/bulk-destroy', [MobileAdminSessionController::class, 'bulkDestroy']);
    Route::delete('/sessions/{sessionId}', [MobileAdminSessionController::class, 'destroy']);

    Route::post('/impersonation/exit', [MobileAdminImpersonationController::class, 'exit']);
    Route::get('/impersonation/logs', [MobileAdminImpersonationController::class, 'logs']);
    Route::post('/impersonation/{user}/start', [MobileAdminImpersonationController::class, 'start']);
});
