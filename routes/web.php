<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameSessionController;
use App\Http\Controllers\ImageUploadController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Organizer area
Route::middleware(['auth', 'verified', 'organizer'])->group(function () {
    Route::get('quizzes', [QuizController::class, 'index'])->name('quizzes.index');
    Route::get('quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('quizzes', [QuizController::class, 'store'])->name('quizzes.store');
    Route::get('quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
    Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
    Route::delete('quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');

    Route::post('uploads/image', [ImageUploadController::class, 'store'])->name('uploads.image');

    // Hosting a live game
    Route::post('quizzes/{quiz}/host', [GameSessionController::class, 'store'])->name('host.store');
    Route::get('host/{gameSession}', [GameSessionController::class, 'show'])->name('host.show');
    Route::post('host/{gameSession}/start', [GameSessionController::class, 'start'])->name('host.start');
    Route::post('host/{gameSession}/next', [GameSessionController::class, 'next'])->name('host.next');
    Route::post('host/{gameSession}/reveal', [GameSessionController::class, 'reveal'])->name('host.reveal');
    Route::post('host/{gameSession}/finish', [GameSessionController::class, 'finish'])->name('host.finish');
});

// Participant area (guests allowed)
Route::get('join', [ParticipantController::class, 'showJoin'])->name('join');
Route::post('join', [ParticipantController::class, 'join'])->name('join.store');
Route::get('play/{gameSession}', [ParticipantController::class, 'play'])->name('play');
Route::post('play/{gameSession}/answer', [ParticipantController::class, 'answer'])->name('play.answer');
Route::post('play/{gameSession}/leave', [ParticipantController::class, 'leave'])->name('play.leave');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
