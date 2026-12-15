<?php

use App\Http\Controllers\Programs\ProgramController;
use App\Http\Controllers\Programs\ProgramStatusController;
use App\Http\Controllers\SwitchWorkspaceController;
use App\Http\Controllers\Voters\VoterController;
use App\Http\Controllers\Voters\VoterProfileController;
use App\Http\Controllers\Workspaces\UserController;
use Illuminate\Support\Facades\Route;

// No public landing page: signed-out visitors are sent to the login page by the auth middleware.
Route::redirect('/', '/dashboard')->name('home');

// Every page of the app goes in this group. two-factor.required sends Admins and Officers who have not
// turned on two-factor authentication to the security settings page.
Route::middleware(['auth', 'verified', 'two-factor.required'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::post('workspaces/{workspace}/switch', SwitchWorkspaceController::class)->name('workspaces.switch');

    // Profil Pengundi. The IC is only ever sent in the POST body of the search, never in a URL.
    Route::prefix('voters')->name('voters.')->group(function () {
        Route::get('/', [VoterController::class, 'index'])->name('index');
        Route::post('search', [VoterController::class, 'search'])->middleware('throttle:60,1')->name('search');
        Route::get('{voter}', [VoterController::class, 'show'])->name('show');
        Route::patch('{voter}/profile', [VoterProfileController::class, 'update'])->name('profile.update');
    });

    // Pengurusan Program. A program of the other workspace is not found, because the model is workspace-scoped.
    Route::prefix('programs')->name('programs.')->group(function () {
        Route::get('/', [ProgramController::class, 'index'])->name('index');
        Route::get('create', [ProgramController::class, 'create'])->name('create');
        Route::post('/', [ProgramController::class, 'store'])->name('store');
        Route::get('{program}', [ProgramController::class, 'show'])->name('show');
        Route::get('{program}/edit', [ProgramController::class, 'edit'])->name('edit');
        Route::patch('{program}', [ProgramController::class, 'update'])->name('update');
        Route::post('{program}/status', ProgramStatusController::class)->name('status');
    });

    Route::prefix('workspace/users')->name('workspace.users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::patch('{membership}', [UserController::class, 'update'])->name('update');
        Route::delete('{membership}', [UserController::class, 'destroy'])->name('destroy');
        Route::post('{membership}/resend', [UserController::class, 'resend'])->middleware('throttle:6,1')->name('resend');
    });
});

require __DIR__.'/settings.php';
