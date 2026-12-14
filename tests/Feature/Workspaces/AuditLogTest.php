<?php

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;

it('cannot be updated', function () {
    $log = AuditLog::factory()->create();

    $log->action = AuditAction::AidConfirmed;
    $log->save();
})->throws(LogicException::class, 'cannot be updated');

it('cannot be deleted', function () {
    $log = AuditLog::factory()->create();

    $log->delete();
})->throws(LogicException::class, 'cannot be deleted');

it('records the user, action, subject and changes', function () {
    $workspace = Workspace::factory()->create();
    $user = User::factory()->inWorkspace($workspace)->create();

    $log = AuditLog::record($user, AuditAction::ProfileUpdated, $workspace, ['remarks' => 'dikemas kini']);

    expect($log->workspace_id)->toBe($workspace->id)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->action)->toBe(AuditAction::ProfileUpdated)
        ->and($log->changes)->toBe(['remarks' => 'dikemas kini'])
        ->and($log->created_at)->not->toBeNull();
});
