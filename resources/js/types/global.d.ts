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
            auth: Auth;
            workspace: WorkspaceSummary | null;
            workspaces: WorkspaceSummary[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
