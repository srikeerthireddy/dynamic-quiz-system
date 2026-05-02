<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuizSystem\QuizController;
use App\Http\Controllers\QuizSystem\QuestionController;
use App\Http\Controllers\QuizSystem\AttemptController;
use App\Http\Controllers\QuizSystem\ResultController;

Route::get('/', function () {
    return view('welcome');
});

/**
 * Quiz Management Routes
 */
Route::prefix('quiz')->name('quiz.')->controller(QuizController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{id}/edit', 'edit')->name('edit');
    Route::put('/{id}', 'update')->name('update');
    Route::post('/{id}/publish', 'publish')->name('publish');
    Route::post('/{id}/unpublish', 'unpublish')->name('unpublish');
    Route::delete('/{id}', 'destroy')->name('destroy');
    Route::post('/{id}/duplicate', 'duplicate')->name('duplicate');
    Route::get('/{id}/statistics', 'statistics')->name('statistics');
    Route::get('/types', 'getQuestionTypes')->name('types');
});

/**
 * Question Management Routes
 */
Route::prefix('quiz/{quizId}/question')->name('question.')->controller(QuestionController::class)->group(function () {
    Route::post('/', 'store')->name('store');
    Route::put('/{questionId}', 'update')->name('update');
    Route::delete('/{questionId}', 'destroy')->name('destroy');
    Route::post('/{questionId}/option', 'addOption')->name('add-option');
    Route::delete('/option/{optionId}', 'deleteOption')->name('delete-option');
    Route::post('/{quizId}/reorder', 'reorder')->name('reorder');
    Route::get('/{questionId}/statistics', 'statistics')->name('statistics');
    Route::get('/{questionId}/validate', 'validate')->name('validate');
});

/**
 * Quiz Attempt Routes
 */
Route::prefix('quiz/{quizId}/attempt')->name('attempt.')->controller(AttemptController::class)->group(function () {
    Route::get('/start', 'start')->name('start');
    Route::get('/{attemptId}/question/{questionId}', 'showQuestion')->name('question');
    Route::post('/{attemptId}/question/{questionId}', 'submitAnswer')->name('submit-answer');
    Route::post('/{attemptId}/submit', 'submit')->name('submit');
    Route::post('/{attemptId}/abandon', 'abandon')->name('abandon');
    Route::get('/{attemptId}/progress', 'getProgress')->name('progress');
});

/**
 * Quiz Results Routes
 */
Route::prefix('quiz/{quizId}/attempt/{attemptId}')->name('attempt.')->controller(AttemptController::class)->group(function () {
    Route::get('/results', 'showResults')->name('results');
});

/**
 * Analytics & Results Routes
 */
Route::prefix('quiz/{quizId}')->name('result.')->controller(ResultController::class)->group(function () {
    Route::get('/results/{attemptId}', 'show')->name('show');
    Route::get('/results/{attemptId}/answer/{questionId}', 'answerDetail')->name('answer-detail');
    Route::get('/results/{attemptId}/export-pdf', 'exportPdf')->name('export-pdf');
    Route::get('/analytics', 'quizAnalytics')->name('analytics');
    Route::get('/leaderboard', 'leaderboard')->name('leaderboard');
});
