<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\MatchController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

// Public Landing Page
Route::get('/', function () {
    return view('welcome');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    // registration endpoint is securely protected by Spatie's Honeypot spam/bot filter
    Route::post('/register', [RegisterController::class, 'store'])->middleware(ProtectAgainstSpam::class);
});

// Authenticated Tournament and Match Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [TournamentController::class, 'index'])->name('dashboard');

    Route::prefix('tournaments')->name('tournaments.')->group(function () {
        Route::get('/create', [TournamentController::class, 'create'])->name('create');
        Route::post('/', [TournamentController::class, 'store'])->name('store');
        Route::get('/{tournament}', [TournamentController::class, 'show'])->name('show')->middleware('etag');
        Route::post('/{tournament}/participants', [TournamentController::class, 'addParticipant'])->name('participants.add');
        Route::post('/{tournament}/bracket', [TournamentController::class, 'generateBracket'])->name('bracket.generate');
        Route::post('/{tournament}/simulate-all', [TournamentController::class, 'simulateAllReady'])->name('simulate.all');
    });

    Route::post('/matches/{match}/result', [MatchController::class, 'recordResult'])->name('matches.result.record');
    Route::post('/matches/{match}/simulate', [MatchController::class, 'simulate'])->name('matches.simulate');
    Route::get('/matches/{match}/simulation-log', [MatchController::class, 'showSimulationLog'])->name('matches.simulation-log');
});
