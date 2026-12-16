import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Building2, ChevronDown, WifiOff } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { useMobileMenu } from '@/components/mobile-menu-context';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { useOnlineStatus } from '@/hooks/use-online-status';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

/**
 * The top of the page on phones. Left: a back arrow on a page that sits under another one, otherwise the logo,
 * then the title of the page. Right: the workspace you are working in (or "Luar talian" when there is no
 * connection) and your avatar. The right side opens the same "Lagi" sheet as the bottom bar, where you switch
 * workspace or log out. Wide screens keep the breadcrumb header (this is hidden from the md breakpoint up).
 */
export function MobileTopBar({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItem[];
}) {
    const { auth, workspace, name } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();
    const { setOpen } = useMobileMenu();
    const online = useOnlineStatus();
    const getInitials = useInitials();

    const current = breadcrumbs.at(-1);
    // Two crumbs: the one before the last is the parent. One crumb that is not this very page (the voter profile
    // under "Profil Pengundi"): that crumb is the parent.
    const parent =
        breadcrumbs.length > 1
            ? breadcrumbs[breadcrumbs.length - 2]
            : current && !isCurrentUrl(current.href)
              ? current
              : null;

    return (
        <header
            className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-2 border-b bg-background/95 px-3 pt-[env(safe-area-inset-top)] backdrop-blur md:hidden"
            data-test="mobile-top-bar"
        >
            {parent ? (
                <Link
                    href={parent.href}
                    aria-label={`Kembali ke ${parent.title}`}
                    className="-ml-1 flex size-9 shrink-0 items-center justify-center rounded-full hover:bg-accent"
                >
                    <ArrowLeft className="size-5" />
                </Link>
            ) : (
                <Link href={dashboard()} aria-label={name} className="shrink-0">
                    <AppLogoIcon className="size-8" />
                </Link>
            )}

            <h1 className="min-w-0 flex-1 truncate text-base font-semibold">
                {current?.title ?? name}
            </h1>

            {auth.user && (
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    aria-haspopup="dialog"
                    aria-label="Buka menu akaun"
                    className="flex shrink-0 items-center gap-2 rounded-full border py-1 pr-1 pl-3 text-xs font-medium"
                    data-test="mobile-account"
                >
                    {online ? (
                        <>
                            <Building2 className="size-3.5 text-muted-foreground" />
                            <span className="max-w-24 truncate">
                                {workspace?.name ?? 'Akaun'}
                            </span>
                            <ChevronDown className="size-3 text-muted-foreground" />
                        </>
                    ) : (
                        <>
                            <WifiOff className="size-3.5 text-amber-600" />
                            <span className="text-amber-700 dark:text-amber-500">
                                Luar talian
                            </span>
                        </>
                    )}
                    <Avatar className="size-7">
                        <AvatarImage
                            src={auth.user.avatar}
                            alt={auth.user.name}
                        />
                        <AvatarFallback className="bg-neutral-200 text-[10px] text-black dark:bg-neutral-700 dark:text-white">
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                </button>
            )}
        </header>
    );
}
