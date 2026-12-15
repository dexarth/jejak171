import { Link, router } from '@inertiajs/react';
import type { MouseEvent } from 'react';
import { LogOut, Settings } from 'lucide-react';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { pendingCount, wipeAll } from '@/lib/offline-queue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

export function UserMenuContent({ user }: Props) {
    const cleanup = useMobileNavigation();

    // Entries saved on a counter device while offline are personal data, so they never outlive the login.
    // Warn first if some have not been sent yet: signing out discards them.
    const handleLogout = async (event: MouseEvent) => {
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

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full cursor-pointer"
                        href={edit()}
                        prefetch
                        onClick={cleanup}
                    >
                        <Settings className="mr-2" />
                        Tetapan
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild>
                <Link
                    className="block w-full cursor-pointer"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <LogOut className="mr-2" />
                    Log keluar
                </Link>
            </DropdownMenuItem>
        </>
    );
}
