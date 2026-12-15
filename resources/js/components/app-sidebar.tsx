import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    ClipboardCheck,
    Database,
    HandHelping,
    LayoutGrid,
    Search,
    Tags,
    UserCheck,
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
import { index as aid } from '@/routes/aid';
import { index as aidTypes } from '@/routes/aid-types';
import { index as checkIn } from '@/routes/checkin';
import { index as participants } from '@/routes/participants';
import { index as rollImports } from '@/routes/roll-imports';
import { index as programs } from '@/routes/programs';
import { index as voters } from '@/routes/voters';
import { index as users } from '@/routes/workspace/users';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { workspace, auth } = usePage().props;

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

        // Confirming aid handoffs and reviewing temporary participants: Pentadbir and Pegawai.
        mainNavItems.push(
            {
                title: 'Serahan Bantuan',
                href: aid(),
                icon: HandHelping,
            },
            {
                title: 'Peserta Sementara',
                href: participants(),
                icon: UserCheck,
            },
        );
    }

    // Managing users and aid types is for the Pentadbir of the active workspace only.
    if (workspace?.role.value === 'admin') {
        mainNavItems.push(
            {
                title: 'Jenis Bantuan',
                href: aidTypes(),
                icon: Tags,
            },
            {
                title: 'Pengguna',
                href: users(),
                icon: Users,
            },
        );
    }

    // The shared SPR roll belongs to no workspace, so only a super admin imports it.
    if (auth.is_super_admin) {
        mainNavItems.push({
            title: 'Import Daftar Pemilih',
            href: rollImports(),
            icon: Database,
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
