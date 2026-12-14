export type WorkspaceRoleValue =
    | 'admin'
    | 'officer'
    | 'counter_staff'
    | 'viewer';

export type WorkspaceRole = {
    value: WorkspaceRoleValue;
    label: string;
};

/** The active workspace, or one the user can switch to, with the user's role in it. */
export type WorkspaceSummary = {
    id: number;
    key: string;
    name: string;
    role: WorkspaceRole;
};

/** One row on the user management page (Pentadbir only). */
export type WorkspaceMember = {
    id: number;
    name: string;
    email: string;
    role: WorkspaceRole;
    pending: boolean;
    two_factor: boolean;
    is_self: boolean;
};
