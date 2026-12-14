<?php

use App\Http\Controllers\SwitchWorkspaceController;
use App\Http\Controllers\Workspaces\UserController;
use Illuminate\Support\Facades\Route;

// No public landing page: signed-out visitors are sent to the login page by the auth middleware.
Route::redirect('/', '/dashboard')->name('home');

// Every page of the app goes in this group. two-factor.required sends Admins and Officers who have not
// turned on two-factor authentication to the security settings page.
Route::middleware(['auth', 'verified', 'two-factor.required'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::post('workspaces/{workspace}/switch', SwitchWorkspaceController::class)->name('workspaces.switch');

    Route::prefix('workspace/users')->name('workspace.users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::patch('{membership}', [UserController::class, 'update'])->name('update');
        Route::delete('{membership}', [UserController::class, 'destroy'])->name('destroy');
        Route::post('{membership}/resend', [UserController::class, 'resend'])->middleware('throttle:6,1')->name('resend');
    });
});

require __DIR__.'/settings.php';
