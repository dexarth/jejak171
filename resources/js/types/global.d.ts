import type { Auth } from '@/types/auth';
import type { WorkspaceSummary } from '@/types/workspace';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            /** Whether aid counts only after a Pegawai or Pentadbir confirms the handoff. */
            aid_requires_confirmation: boolean;
            /** Whether counter staff must tick that the privacy notice was given (PRIVACY_NOTICE_REQUIRED). */
            privacy_notice_required: boolean;
            /** Whether Pentadbir and Pegawai must use two-factor authentication (TWO_FACTOR_REQUIRED). */
            two_factor_required: boolean;
            /** Whether login with a passkey is switched on (PASSKEYS_ENABLED). */
            passkeys_enabled: boolean;
            auth: Auth;
            workspace: WorkspaceSummary | null;
            workspaces: WorkspaceSummary[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
