import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { MobileBottomNav } from '@/components/mobile-bottom-nav';
import { MobileMenuProvider } from '@/components/mobile-menu-context';
import { MobileTopBar } from '@/components/mobile-top-bar';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <MobileMenuProvider>
                <AppSidebar />
                {/* On phones the bar at the bottom covers the last 4rem of the page, so leave room for it. */}
                <AppContent
                    variant="sidebar"
                    className="min-w-0 overflow-x-clip pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0"
                >
                    <MobileTopBar breadcrumbs={breadcrumbs} />
                    <AppSidebarHeader breadcrumbs={breadcrumbs} />
                    {children}
                </AppContent>
                <MobileBottomNav />
            </MobileMenuProvider>
        </AppShell>
    );
}
