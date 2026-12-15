<?php

namespace App\Actions\Programs;

use App\Enums\AuditAction;
use App\Enums\ProgramStatus;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ChangeProgramStatus
{
    /**
     * Move a program to its next stage and record it. The caller must already have authorised it
     * (ProgramPolicy::changeStatus).
     *
     * @throws ValidationException when the program cannot move to that stage from where it is
     */
    public function __invoke(User $actor, Program $program, ProgramStatus $to): void
    {
        $from = $program->status;

        if (! $from->canMoveTo($to)) {
            throw ValidationException::withMessages([
                'status' => 'Program berstatus "'.$from->label().'" tidak boleh ditukar kepada "'.$to->label().'".',
            ]);
        }

        $program->update(['status' => $to]);

        AuditLog::record($actor, AuditAction::ProgramStatusChanged, $program, [
            'from' => $from->value,
            'to' => $to->value,
        ]);
    }
}
