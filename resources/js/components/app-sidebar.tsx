import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    ClipboardCheck,
    LayoutGrid,
    Search,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { WorkspaceSwitcher } from '@/components/workspace-switcher';
import { dashboard } from '@/routes';
import { index as checkIn } from '@/routes/checkin';
import { index as programs } from '@/routes/programs';
import { index as voters } from '@/routes/voters';
import { index as users } from '@/routes/workspace/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { workspace } = usePage().props;

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    // Looking voters up and editing their profiles is for Pentadbir and Pegawai.
    if (
        workspace?.role.value === 'admin' ||
        workspace?.role.value === 'officer'
    ) {
        mainNavItems.push({
            title: 'Profil Pengundi',
            href: voters(),
            icon: Search,
        });
    }

    // The counter: Pentadbir, Pegawai and Petugas Kaunter.
    if (
        workspace?.role.value === 'admin' ||
        workspace?.role.value === 'officer' ||
        workspace?.role.value === 'counter_staff'
    ) {
        mainNavItems.push({
            title: 'Pendaftaran Peserta',
            href: checkIn(),
            icon: ClipboardCheck,
        });
    }

    // Programs are managed by Pentadbir and Pegawai.
    if (
        workspace?.role.value === 'admin' ||
        workspace?.role.value === 'officer'
    ) {
        mainNavItems.push({
            title: 'Program',
            href: programs(),
            icon: CalendarDays,
        });
    }

    // Managing users is for the Pentadbir of the active workspace only.
    if (workspace?.role.value === 'admin') {
        mainNavItems.push({
            title: 'Pengguna',
            href: users(),
            icon: Users,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <WorkspaceSwitcher />
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
