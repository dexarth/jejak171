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
            auth: Auth;
            workspace: WorkspaceSummary | null;
            workspaces: WorkspaceSummary[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
