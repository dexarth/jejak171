<?php

namespace App\Enums;

/**
 * What an audit log row records. Add a case here before logging a new kind of event.
 */
enum AuditAction: string
{
    case ProfileViewed = 'profile.viewed';
    case ProfileUpdated = 'profile.updated';
    case AidConfirmed = 'aid.confirmed';
    case WorkspaceSwitched = 'workspace.switched';
}
