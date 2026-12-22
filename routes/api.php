<?php

use App\Http\Controllers\api\AiController;
use App\Http\Controllers\api\AppointmentController;
use App\Http\Controllers\api\HealthController;
use App\Http\Controllers\api\InquiryController;
use App\Http\Controllers\api\NotificationsController;
use App\Http\Controllers\api\ServicesController;
use App\Http\Controllers\api\SettingsController;
use App\Http\Controllers\api\UserController;
use App\Http\Controllers\auth\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

    // register & login
Route::prefix('v1')->middleware(['throttle:10,1'])->group(function (){
    Route::post('register',[AuthController::class,'register']);
    Route::post('login',[authController::class,'login']);
});

    // log out and getMe
Route::prefix('v1')->middleware(['auth:sanctum','throttle:10,1'])->group(function (){
    Route::post('logout',[authController::class,'logout']);
    Route::get('getMe',[AuthController::class,'getMe']);
});

    // user management only admins $ super_admins
Route::prefix('v1')->middleware(['auth:sanctum', 'role:admin,super_admin'])->group(function () {
    Route::get('users',[UserController::class,'index']);
    Route::get('userActivity',[UserController::class,'userActivity']);
    Route::get('users/{user}',[UserController::class,'oneUser']);
    Route::patch('users/update/{user}',[UserController::class,'update']);
    Route::patch('users/suspend/{user}', [UserController::class, 'softDelete']);
    Route::patch('users/create_admin/{user}', [UserController::class, 'makeAdmin']);
    Route::patch('users/demote_admin/{user}', [UserController::class, 'demoteAdmin']);
    Route::patch('users/unsuspend/{user}', [UserController::class, 'unsuspend']);
});


    // notifications management
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {
    Route::get('notifications', [NotificationsController::class,'index']);
    Route::post('notifications/markAsRead', [ NotificationsController::class, 'markAllAsRead']);
    Route::delete('notifications/{id}',[NotificationsController::class,'destroy']);
});


    // settings management
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {
    Route::patch('password',[SettingsController::class,'updatePassword']);
    Route::patch('usernameOrEmail',[SettingsController::class,'updateUserInfo']);
    Route::delete('deleteAccount',[SettingsController::class,'deleteAccount']);
});

    // health checks
Route::prefix('v1')->middleware(['auth:sanctum','role:admin,super_admin','verified','throttle:10,1'])
->group(function () {
    // Check Laravel + MySQL 
    Route::get('health', [HealthController::class, 'health']); 
    // Checks if api is alive 
    Route::get('health/live', [HealthController::class, 'live']);
});

// ai route
Route::prefix('v1')->group(function(){
    Route::post('ai/chat',[AiController::class,'chat']);
});

// services management
Route::get('v1/services',[ServicesController::class,'index']);
Route::prefix('v1')->middleware(['auth:sanctum','throttle:10,1'])->group(function () {
    Route::post('services',[ServicesController::class,'create']);
    Route::patch('services/{service}',[ServicesController::class,'update']);
    Route::delete('services/{service}',[ServicesController::class,'destroy']);
});

// appointment management
Route::prefix('v1')->middleware(['throttle:10,1'])->group(function () {
   Route::post('appointments',[AppointmentController::class,'create']);
});

Route::prefix('v1')->middleware(['throttle:10,1','auth:sanctum'])->group(function () {
   Route::get('appointments',[AppointmentController::class,'index']);
   Route::delete('appointments/{appointment}',[AppointmentController::class,'destroy']);

});

// inquiry management
Route::prefix('v1')->middleware(['throttle:10,1'])->group(function () {
   Route::post('inquiry',[InquiryController::class,'create']);
});

Route::prefix('v1')->middleware(['throttle:10,1','auth:sanctum'])->group(function () {
   Route::get('inquiry',[InquiryController::class,'index']);
   Route::delete('appointments/{appointment}',[InquiryController::class,'destroy']);
   Route::patch('inquiry/{inquiry}',[InquiryController::class,'reply']);

});