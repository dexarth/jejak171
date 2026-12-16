import { router } from '@inertiajs/react';
import type { MouseEvent } from 'react';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { pendingCount, wipeAll } from '@/lib/offline-queue';
import { logout } from '@/routes';

/**
 * Signs the user out. Used by the account menu in the sidebar and by the "Lagi" sheet on phones.
 */
export function useLogout() {
    const cleanup = useMobileNavigation();

    // Entries saved on a counter device while offline are personal data, so they never outlive the login.
    // Warn first if some have not been sent yet: signing out discards them.
    return async (event: MouseEvent) => {
        event.preventDefault();

        let waiting = 0;

        try {
            waiting = await pendingCount();
        } catch {
            // No local storage available: nothing was saved on this device.
        }

        if (
            waiting > 0 &&
            !window.confirm(
                `Ada ${waiting} entri luar talian yang belum dihantar pada peranti ini. Log keluar akan membuangnya. Teruskan?`,
            )
        ) {
            return;
        }

        try {
            await wipeAll();
        } catch {
            // Nothing to wipe.
        }

        cleanup();
        router.flushAll();
        router.post(logout());
    };
}
