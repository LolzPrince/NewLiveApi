<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnimalController;
use App\Http\Controllers\AnnouncementsController;
use App\Http\Controllers\CommentsController;
use App\Http\Controllers\ModeratorController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\UserController;

use Illuminate\Support\Facades\Route;


Route::post("/registration", [UserController::class, "register"]);
Route::post('/verify_email', [UserController::class, 'verify']);
Route::post('/resend_verification', [UserController::class, 'resend']);
Route::post("/auth", [UserController::class, "auth"]);
Route::post("/announcements", [AnnouncementsController::class, "search"]);
Route::get("/announcements_{id}", [AnnouncementsController::class, "get"]);
Route::post("/announcements_types", [AnnouncementsController::class, "get_types"]);
Route::post("/announcement_statuses", [AnnouncementsController::class, "get_statuses"]);
Route::post("/animals", [AnimalController::class, "all"]);
Route::post("/announcements_del", [AnnouncementsController::class, "delite_ann"]);
Route::get("/comments", [CommentsController::class, "get_all"]);
Route::post("/notes", [NoteController::class, "get_notes"]);
Route::middleware('auth:api')->group(function () {
    Route::post("/user", [UserController::class, "getUser"]);
    Route::post("/announcements_main", [AnnouncementsController::class, "main_ann"]);
    Route::post("/announcements_add", [AnnouncementsController::class, "add"]);
    Route::post("/announcements_edit", [AnnouncementsController::class, "editAnnouncement"]);
    Route::post('/comments', [CommentsController::class, 'store']);
    Route::prefix('moderator')->group(function (){
        Route::get('/announcements', [ModeratorController::class, 'getPendingAnnouncements']);
        Route::post('/announcements/{id}/approve', [ModeratorController::class, 'approveAnnouncement']);
        Route::post('/announcements/{id}/reject', [ModeratorController::class, 'rejectAnnouncement']);

        // Роуты для работы с отзывами на модерации
        Route::get('/reviews', [ModeratorController::class, 'getPendingReviews']);
        Route::post('/reviews/{id}/approve', [ModeratorController::class, 'approveReview']);
        Route::post('/reviews/{id}/reject', [ModeratorController::class, 'rejectReview']);
    });
    Route::prefix('admin')->group(function () {
        // Управление модераторами
        Route::prefix('moderators')->group(function () {
            Route::get('/', [AdminController::class, 'index']);
            Route::post('/', [AdminController::class, 'store']);
            Route::get('/{id}', [AdminController::class, 'show']);
            Route::put('/{id}', [AdminController::class, 'update']);
            Route::delete('/{id}', [AdminController::class, 'destroy']);
        });

        // Управление пользователями
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

        // Управление отзывами
        Route::get('/reviews', [AdminController::class, 'getReviews']);
        Route::delete('/reviews/{id}', [AdminController::class, 'deleteReview']);

        // Управление объявлениями
        Route::get('/advertisements', [AdminController::class, 'getAdvertisements']);
        Route::delete('/advertisements/{id}', [AdminController::class, 'deleteAdvertisement']);
    });
});
Route::prefix('password')->group(function() {
    Route::post('/reset-request', [UserController::class, "requestPasswordReset"]);
    Route::post('/reset-verify', [UserController::class, "verifyCode"]);
    Route::post('/reset', [UserController::class, "resetPassword"]);
});
