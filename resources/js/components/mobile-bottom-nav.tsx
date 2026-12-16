import { Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    Check,
    LogOut,
    MoreHorizontal,
    Settings,
} from 'lucide-react';
import { useMobileMenu } from '@/components/mobile-menu-context';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { UserInfo } from '@/components/user-info';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useLogout } from '@/hooks/use-logout';
import { useNavItems } from '@/hooks/use-nav-items';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/profile';
import { switchMethod } from '@/routes/workspaces';

/** How many pages get their own tab. Everything else, and the account, goes under "Lagi". */
const TABS = 4;

/** The full titles do not fit under a tab, so the bar uses these. The "Lagi" sheet shows the full ones. */
const shortTitle: Record<string, string> = {
    'Profil Pengundi': 'Pengundi',
    'Pendaftaran Peserta': 'Daftar',
    'Serahan Bantuan': 'Bantuan',
};

/**
 * The navigation on phones: a bar fixed to the bottom with the first pages of the menu, and a "Lagi" tab that
 * opens a sheet with the other pages, the workspace, settings and log out. Wide screens keep the sidebar
 * (this component is hidden from the md breakpoint up).
 */
export function MobileBottomNav() {
    const items = useNavItems();
    const { auth, workspace, workspaces } = usePage().props;
    const { currentUrl, isCurrentUrl } = useCurrentUrl();
    const logout = useLogout();
    const { open: moreOpen, setOpen: setMoreOpen } = useMobileMenu();

    if (!auth.user) {
        return null;
    }

    const tabs = items.slice(0, TABS);
    const rest = items.slice(TABS);
    const onSettings = currentUrl.startsWith('/settings');
    const moreActive =
        onSettings || rest.some((item) => isCurrentUrl(item.href));

    return (
        <>
            <nav
                aria-label="Navigasi utama"
                className="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
                data-test="mobile-bottom-nav"
            >
                <ul
                    className="grid"
                    style={{
                        gridTemplateColumns: `repeat(${tabs.length + 1}, minmax(0, 1fr))`,
                    }}
                >
                    {tabs.map((item) => {
                        const active = isCurrentUrl(item.href);

                        return (
                            <li key={item.title}>
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex h-16 flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium transition-colors',
                                        active
                                            ? 'text-primary'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {item.icon && (
                                        <item.icon
                                            className={cn(
                                                'size-5',
                                                active && 'stroke-[2.4]',
                                            )}
                                        />
                                    )}
                                    <span className="w-full truncate text-center">
                                        {shortTitle[item.title] ?? item.title}
                                    </span>
                                </Link>
                            </li>
                        );
                    })}
                    <li>
                        <button
                            type="button"
                            onClick={() => setMoreOpen(true)}
                            aria-haspopup="dialog"
                            className={cn(
                                'flex h-16 w-full flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium transition-colors',
                                moreActive
                                    ? 'text-primary'
                                    : 'text-muted-foreground',
                            )}
                            data-test="mobile-more"
                        >
                            <MoreHorizontal className="size-5" />
                            <span>Lagi</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <Sheet open={moreOpen} onOpenChange={setMoreOpen}>
                <SheetContent
                    side="bottom"
                    className="max-h-[85dvh] gap-0 overflow-y-auto rounded-t-2xl pb-[env(safe-area-inset-bottom)]"
                >
                    <SheetTitle className="sr-only">Menu lagi</SheetTitle>

                    <div className="flex items-center gap-3 border-b p-4 pr-12">
                        <UserInfo user={auth.user} showEmail />
                    </div>

                    {workspace && (
                        <div className="space-y-1 border-b p-2">
                            {workspaces.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    disabled={item.id === workspace.id}
                                    onClick={() => {
                                        setMoreOpen(false);
                                        router.post(
                                            switchMethod.url(item.id),
                                            {},
                                            { preserveState: false },
                                        );
                                    }}
                                    className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left disabled:opacity-100"
                                >
                                    <span className="flex size-9 items-center justify-center rounded-md border bg-background">
                                        <Building2 className="size-4" />
                                    </span>
                                    <span className="grid flex-1 leading-tight">
                                        <span className="text-sm font-medium">
                                            {item.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {item.role.label}
                                        </span>
                                    </span>
                                    {item.id === workspace.id && (
                                        <Check className="size-4" />
                                    )}
                                </button>
                            ))}
                        </div>
                    )}

                    <ul className="space-y-1 p-2">
                        {rest.map((item) => (
                            <li key={item.title}>
                                <Link
                                    href={item.href}
                                    prefetch
                                    onClick={() => setMoreOpen(false)}
                                    className={cn(
                                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium',
                                        isCurrentUrl(item.href) &&
                                            'bg-accent text-accent-foreground',
                                    )}
                                >
                                    {item.icon && (
                                        <item.icon className="size-5 text-muted-foreground" />
                                    )}
                                    {item.title}
                                </Link>
                            </li>
                        ))}
                        <li>
                            <Link
                                href={edit()}
                                onClick={() => setMoreOpen(false)}
                                className={cn(
                                    'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium',
                                    onSettings &&
                                        'bg-accent text-accent-foreground',
                                )}
                            >
                                <Settings className="size-5 text-muted-foreground" />
                                Tetapan
                            </Link>
                        </li>
                        <li>
                            <button
                                type="button"
                                onClick={logout}
                                className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-destructive"
                                data-test="mobile-logout"
                            >
                                <LogOut className="size-5" />
                                Log keluar
                            </button>
                        </li>
                    </ul>
                </SheetContent>
            </Sheet>
        </>
    );
}
