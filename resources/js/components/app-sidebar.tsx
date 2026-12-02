import { Link } from '@inertiajs/react';
import {
    Banknote,
    BookUser,
    ClipboardList,
    House,
    LayoutGrid,
    ListChecks,
    Package,
    PackageCheck,
    Settings2,
    Shapes,
    ShoppingCart,
    Tags,
    Truck,
    Users,
    Wallet,
    Warehouse,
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
import { useCan } from '@/hooks/use-can';
import { dashboard } from '@/routes';
import { index as bookersIndex } from '@/routes/admin/bookers';
import { index as brandsIndex } from '@/routes/admin/brands';
import { index as cashIndex } from '@/routes/admin/cash';
import { index as deliveriesIndex } from '@/routes/admin/deliveries';
import { index as homeIndex } from '@/routes/admin/home';
import { index as inventoryIndex } from '@/routes/admin/inventory';
import { index as khataIndex } from '@/routes/admin/khata';
import { index as payablesIndex } from '@/routes/admin/payables';
import { index as ordersIndex } from '@/routes/admin/purchase-orders';
import { reorder as reorderReport } from '@/routes/admin/reports';
import { edit as shopSettingsEdit } from '@/routes/admin/shop-settings';
import { index as lookupsIndex } from '@/routes/admin/lookups';
import { index as productsIndex } from '@/routes/admin/products';
import { index as suppliersIndex } from '@/routes/admin/suppliers';
import { index as usersIndex } from '@/routes/admin/users';
import type { NavGroup } from '@/types';

const navGroups: NavGroup[] = [
    {
        label: 'Shop',
        items: [
            {
                title: 'Dashboard',
                href: dashboard(),
                icon: LayoutGrid,
            },
            {
                title: 'Inventory',
                href: inventoryIndex(),
                icon: Warehouse,
                permission: 'reports.stock',
            },
            {
                title: 'Daily cash',
                href: cashIndex(),
                icon: Banknote,
                permission: 'cash.submit',
            },
            {
                title: 'Khata',
                href: khataIndex(),
                icon: BookUser,
                permission: 'khata.manage',
            },
            {
                title: 'Home expenses',
                href: homeIndex(),
                icon: House,
                permission: 'home.record_items',
            },
        ],
    },
    {
        label: 'Purchasing',
        items: [
            {
                title: 'What to order',
                href: reorderReport(),
                icon: ListChecks,
                permission: 'reports.stock',
            },
            {
                title: 'Purchase orders',
                href: ordersIndex(),
                icon: ShoppingCart,
                permission: 'purchasing.manage',
            },
            {
                title: 'Deliveries',
                href: deliveriesIndex(),
                icon: PackageCheck,
                permission: 'purchasing.manage',
            },
            {
                title: 'Payables',
                href: payablesIndex(),
                icon: Wallet,
                permission: 'payables.manage',
            },
        ],
    },
    {
        label: 'Catalog',
        items: [
            { title: 'Products', href: productsIndex(), icon: Package },
            { title: 'Brands', href: brandsIndex(), icon: Tags },
            { title: 'Bookers', href: bookersIndex(), icon: ClipboardList },
            { title: 'Suppliers', href: suppliersIndex(), icon: Truck },
            {
                title: 'Categories & units',
                href: lookupsIndex(),
                icon: Shapes,
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                title: 'Users',
                href: usersIndex(),
                icon: Users,
                permission: 'users.manage',
            },
            {
                title: 'Shop settings',
                href: shopSettingsEdit(),
                icon: Settings2,
                permission: 'settings.manage',
            },
        ],
    },
];

export function AppSidebar() {
    const can = useCan();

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
            </SidebarHeader>

            <SidebarContent>
                {navGroups.map((group) => {
                    const items = group.items.filter((item) =>
                        can(item.permission),
                    );

                    return items.length > 0 ? (
                        <NavMain
                            key={group.label}
                            label={group.label}
                            items={items}
                        />
                    ) : null;
                })}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
