import { router, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useIsMobile } from '@/hooks/use-mobile';
import { switchMethod } from '@/routes/workspaces';

/**
 * Shows the workspace the user is working in and their role in it. Users who belong to more than
 * one workspace can switch. A switch is explicit, audited on the server, and lands on the dashboard.
 */
export function WorkspaceSwitcher() {
    const { workspace, workspaces } = usePage().props;
    const { state } = useSidebar();
    const isMobile = useIsMobile();

    if (!workspace) {
        return null;
    }

    const current = (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md border bg-background">
                <Building2 className="size-4" />
            </div>
            <div className="grid flex-1 text-left text-sm leading-tight">
                <span className="truncate font-medium">{workspace.name}</span>
                <span className="truncate text-xs text-muted-foreground">
                    {workspace.role.label}
                </span>
            </div>
        </>
    );

    if (workspaces.length < 2) {
        return (
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        className="cursor-default hover:bg-transparent"
                        data-test="workspace-current"
                    >
                        {current}
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        );
    }

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            className="data-[state=open]:bg-sidebar-accent"
                            data-test="workspace-switcher"
                        >
                            {current}
                            <ChevronsUpDown className="ml-auto size-4" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                        align="start"
                        side={
                            isMobile
                                ? 'bottom'
                                : state === 'collapsed'
                                  ? 'right'
                                  : 'bottom'
                        }
                    >
                        <DropdownMenuLabel className="text-xs text-muted-foreground">
                            Tukar ruang kerja
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        {workspaces.map((item) => (
                            <DropdownMenuItem
                                key={item.id}
                                className="cursor-pointer gap-2"
                                onSelect={() => {
                                    if (item.id !== workspace.id) {
                                        router.post(
                                            switchMethod.url(item.id),
                                            {},
                                            { preserveState: false },
                                        );
                                    }
                                }}
                            >
                                <div className="grid flex-1 leading-tight">
                                    <span className="text-sm font-medium">
                                        {item.name}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        {item.role.label}
                                    </span>
                                </div>
                                {item.id === workspace.id && (
                                    <Check className="size-4" />
                                )}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
