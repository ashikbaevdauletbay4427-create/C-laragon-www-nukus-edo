<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('documents.index');
    });
Route::patch('/documents/{document}/status', [DocumentController::class, 'updateStatus'])
    ->name('documents.status');
Route::get('/documents/{document}/file', [App\Http\Controllers\DocumentController::class, 'viewFile'])
    ->name('documents.file');
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    // Boshqa barcha ichki route'laringizni ham shu guruh ichiga qo'ying
});