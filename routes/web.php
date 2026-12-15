<?php

use App\Http\Controllers\Aid\AidHandoffController;
use App\Http\Controllers\Aid\AidTypeController;
use App\Http\Controllers\CheckIn\CheckInController;
use App\Http\Controllers\Dashboard\BoundaryController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Programs\CounterController;
use App\Http\Controllers\Programs\ProgramController;
use App\Http\Controllers\Programs\ProgramStatusController;
use App\Http\Controllers\SwitchWorkspaceController;
use App\Http\Controllers\System\RollImportController;
use App\Http\Controllers\Voters\ParticipantController;
use App\Http\Controllers\Voters\PersonHistoryController;
use App\Http\Controllers\Voters\VoterController;
use App\Http\Controllers\Voters\VoterProfileController;
use App\Http\Controllers\Workspaces\UserController;
use Illuminate\Support\Facades\Route;

// No public landing page: signed-out visitors are sent to the login page by the auth middleware.
Route::redirect('/', '/dashboard')->name('home');

// Every page of the app goes in this group. two-factor.required sends Admins and Officers who have not
// turned on two-factor authentication to the security settings page.
Route::middleware(['auth', 'verified', 'two-factor.required'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    // Sistem: for the super admin only. The SPR roll is shared, so no workspace Admin may import it.
    Route::get('system/roll-imports', [RollImportController::class, 'index'])->name('roll-imports.index');

    Route::get('dashboard/boundaries/{layer}', BoundaryController::class)->whereIn('layer', ['duns', 'pdms'])->name('dashboard.boundaries');

    Route::post('workspaces/{workspace}/switch', SwitchWorkspaceController::class)->name('workspaces.switch');

    // Profil Pengundi. The IC is only ever sent in the POST body of the search, never in a URL.
    Route::prefix('voters')->name('voters.')->group(function () {
        Route::get('/', [VoterController::class, 'index'])->name('index');
        Route::post('search', [VoterController::class, 'search'])->middleware('throttle:60,1')->name('search');
        Route::get('{voter}', [VoterController::class, 'show'])->name('show');
        Route::patch('{voter}/profile', [VoterProfileController::class, 'update'])->name('profile.update');
        Route::get('{voter}/history', [PersonHistoryController::class, 'voter'])->name('history');
        Route::post('{voter}/aid', [PersonHistoryController::class, 'storeVoterAid'])->name('aid.store');
    });

    // Peserta Sementara: the Officer's review of people who attended but are not on the roll.
    Route::prefix('participants')->name('participants.')->group(function () {
        Route::get('/', [ParticipantController::class, 'index'])->name('index');
        Route::get('{participant}/history', [PersonHistoryController::class, 'participant'])->name('history');
        Route::post('{participant}/aid', [PersonHistoryController::class, 'storeParticipantAid'])->name('aid.store');
        Route::post('{participant}/review', [ParticipantController::class, 'review'])->name('review');
    });

    // Bantuan: the aid types (Pentadbir), and the list where Pegawai and Pentadbir confirm handoffs.
    Route::prefix('aid-types')->name('aid-types.')->group(function () {
        Route::get('/', [AidTypeController::class, 'index'])->name('index');
        Route::post('/', [AidTypeController::class, 'store'])->name('store');
        Route::patch('{aidType}', [AidTypeController::class, 'update'])->name('update');
    });

    Route::prefix('aid')->name('aid.')->group(function () {
        Route::get('/', [AidHandoffController::class, 'index'])->name('index');
        Route::post('{handoff}/confirm', [AidHandoffController::class, 'confirm'])->middleware('throttle:60,1')->name('confirm');
        Route::delete('{handoff}', [AidHandoffController::class, 'destroy'])->name('destroy');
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
        Route::post('{program}/counters', [CounterController::class, 'store'])->name('counters.store');
        Route::delete('{program}/counters/{counter}', [CounterController::class, 'destroy'])->name('counters.destroy');
    });

    // Pendaftaran Peserta (the counter). The three POST routes take an IC in the body and answer in JSON.
    Route::prefix('check-in')->name('checkin.')->group(function () {
        Route::get('/', [CheckInController::class, 'index'])->name('index');
        Route::get('{program}', [CheckInController::class, 'show'])->name('show');
        Route::post('{program}/lookup', [CheckInController::class, 'lookup'])->middleware('throttle:40,1')->name('lookup');
        Route::post('{program}/attendances', [CheckInController::class, 'attend'])->middleware('throttle:60,1')->name('attendances.store');
        Route::post('{program}/temporary-participants', [CheckInController::class, 'registerTemporary'])->middleware('throttle:30,1')->name('temporary.store');
        Route::post('{program}/sync', [CheckInController::class, 'sync'])->middleware('throttle:30,1')->name('sync');
        Route::post('{program}/aid', [CheckInController::class, 'aid'])->middleware('throttle:60,1')->name('aid.store');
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
