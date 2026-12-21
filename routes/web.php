<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\SectionPortalController;
use App\Http\Controllers\SuperAdminController;
use App\Livewire\MissionTerminal;
use App\Livewire\ShowdownArena;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'landing'])->name('home');
Route::get('/developer', [PortfolioController::class, 'index'])->name('developer.index');
Route::get('/developer/projects/{project:slug}/download', [PortfolioController::class, 'download'])->name('developer.projects.download');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/demo-login/{role}', [AuthController::class, 'demoLogin'])->name('demo.login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/worlds', [GameController::class, 'worlds'])->name('worlds.index');
    Route::get('/missions/{mission:slug}', MissionTerminal::class)->name('missions.show');
    Route::get('/leaderboard', [GameController::class, 'leaderboard'])->name('leaderboard');

    Route::get('/sections', [SectionPortalController::class, 'index'])->name('sections.index');
    Route::post('/sections/join', [SectionPortalController::class, 'joinSection'])->name('sections.join');
    Route::post('/sections/{section}/groups/join', [SectionPortalController::class, 'joinGroup'])->name('sections.groups.join');
    Route::post('/showdown/enter', [SectionPortalController::class, 'enterRoomByCode'])->name('showdown.enter');
    Route::get('/showdown/{room:room_code}', ShowdownArena::class)->name('showdown.show');

    Route::prefix('instructor')->name('instructor.')->group(function () {
        Route::get('/', [InstructorController::class, 'index'])->name('index');
        Route::post('/missions', [InstructorController::class, 'storeMission'])->name('missions.store');
        Route::delete('/missions/{mission}', [InstructorController::class, 'destroyMission'])->name('missions.destroy');

        Route::post('/sections', [InstructorController::class, 'storeSection'])->name('sections.store');
        Route::post('/sections/{section}/memberships/{membership}', [InstructorController::class, 'decideMembership'])->name('sections.memberships.decide');
        Route::post('/sections/{section}/groups', [InstructorController::class, 'storeGroup'])->name('sections.groups.store');
        Route::post('/showdown', [InstructorController::class, 'storeShowdownRoom'])->name('showdown.store');
        Route::post('/showdown/{room}/toggle', [InstructorController::class, 'toggleShowdownRoom'])->name('showdown.toggle');
    });

    Route::get('/super-admin', [SuperAdminController::class, 'index'])->name('superadmin.index');
    Route::post('/super-admin/projects', [SuperAdminController::class, 'storeProject'])->name('superadmin.projects.store');
    Route::delete('/super-admin/projects/{project}', [SuperAdminController::class, 'destroyProject'])->name('superadmin.projects.destroy');
});
