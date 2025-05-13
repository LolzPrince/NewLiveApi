<?php

use App\Http\Controllers\AnimalController;
use App\Http\Controllers\AnnouncementsController;
use App\Http\Controllers\CommentsController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\UserController;

use Illuminate\Support\Facades\Route;


Route::post("/registration", [UserController::class, "register"]);
Route::post('/verify_email', [UserController::class, 'verify']);
Route::post('/resend_verification', [UserController::class, 'resend']);
Route::post("/auth", [UserController::class, "auth"]);
Route::post("/user", [UserController::class, "getUser"]);
Route::post("/announcements", [AnnouncementsController::class, "search"]);
Route::get("/announcements_{id}", [AnnouncementsController::class, "get"]);
Route::post("/announcements_types", [AnnouncementsController::class, "get_types"]);
Route::post("/animals", [AnimalController::class, "all"]);
Route::post("/announcements_del", [AnnouncementsController::class, "delite_ann"]);
Route::post("/comments", [CommentsController::class, "get_all"]);
Route::post("/notes", [NoteController::class, "get_notes"]);
Route::middleware('auth:api')->group(function () {
    Route::post("/announcements_main", [AnnouncementsController::class, "main_ann"]);
    Route::post("/announcements_add", [AnnouncementsController::class, "add"]);
    Route::post("/announcements_edit", [AnnouncementsController::class, "edit_ann"]);
});
Route::prefix('password')->group(function () {
    // Запрос на сброс пароля (отправка кода)
    Route::post('/reset/request', [UserController::class, 'requestPasswordReset']);

    // Подтверждение кода сброса
    Route::post('/reset/verify', [UserController::class, 'verifyPasswordResetCode']);

    // Установка нового пароля
    Route::post('/reset', [UserController::class, 'resetPassword']);

    // Повторная отправка кода (если нужно)
    Route::post('/reset/resend', [UserController::class, 'resendPasswordResetCode']);
});
