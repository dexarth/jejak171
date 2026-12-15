<?php

namespace App\Enums;

/**
 * What an audit log row records. Add a case here before logging a new kind of event.
 */
enum AuditAction: string
{
    case ProfileViewed = 'profile.viewed';
    case ProfileUpdated = 'profile.updated';
    case ProgramStatusChanged = 'program.status_changed';
    case AttendanceRecorded = 'attendance.recorded';
    case ParticipantRegistered = 'participant.registered';
    case AidRecorded = 'aid.recorded';
    case AidConfirmed = 'aid.confirmed';
    case AidRemoved = 'aid.removed';
    case ParticipantReviewed = 'participant.reviewed';
    case WorkspaceSwitched = 'workspace.switched';
    case UserInvited = 'user.invited';
    case InvitationResent = 'user.invitation_resent';
    case UserRoleChanged = 'user.role_changed';
    case UserRemoved = 'user.removed';
    case SuperAdminGranted = 'superadmin.granted';
    case SuperAdminRevoked = 'superadmin.revoked';
}
