import { Link } from '@inertiajs/react';
import { ClipboardCheck, Clock, Coins, PackageMinus } from 'lucide-react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import EmptyRow from '@/components/admin/empty-row';
import FilterTabs from '@/components/admin/filter-tabs';
import IndexPage from '@/components/admin/index-page';
import OrderStatusBadge from '@/components/admin/order-status-badge';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/purchase-orders';
import type { Paginated, PurchaseOrder } from '@/types';

type Stats = {
    open: number;
    partially_received: number;
    received_this_month: number;
    awaiting_value: number;
};

const statusFilters = [
    { value: '', label: 'All' },
    { value: 'open', label: 'Open' },
    { value: 'received', label: 'Received' },
    { value: 'cancelled', label: 'Cancelled' },
];

export default function OrdersIndex({
    orders,
    filters,
    stats,
}: {
    orders: Paginated<PurchaseOrder>;
    filters: { status: string };
    stats: Stats;
}) {
    return (
        <IndexPage
            title="Purchase orders"
            description="Orders placed with bookers. Receive a delivery against an order to add the stock."
            breadcrumbs={[{ title: 'Purchase orders', href: index() }]}
            createHref={PurchaseOrderController.create()}
            createLabel="New order"
            paginator={orders}
            filters={
                <FilterTabs
                    items={statusFilters.map((filter) => ({
                        label: filter.label,
                        href: index({
                            query: filter.value ? { status: filter.value } : {},
                        }),
                        active: filters.status === filter.value,
                    }))}
                />
            }
            stats={
                <StatGrid>
                    <StatCard
                        label="Waiting for delivery"
                        value={stats.open}
                        icon={Clock}
                        tone="warning"
                    />
                    <StatCard
                        label="Partially received"
                        value={stats.partially_received}
                        icon={PackageMinus}
                        tone={
                            stats.partially_received > 0 ? 'warning' : 'default'
                        }
                    />
                    <StatCard
                        label="Received this month"
                        value={stats.received_this_month}
                        icon={ClipboardCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Still to arrive (value)"
                        value={formatPkr(stats.awaiting_value)}
                        icon={Coins}
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Order</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Booker</TableHead>
                        <TableHead className="text-right">Items</TableHead>
                        <TableHead className="text-right">Total</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {orders.data.length === 0 && (
                        <EmptyRow colSpan={6}>No orders found.</EmptyRow>
                    )}
                    {orders.data.map((order) => (
                        <TableRow key={order.id}>
                            <TableCell>
                                <Link
                                    href={PurchaseOrderController.show(
                                        order.id,
                                    )}
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    #{order.id}
                                </Link>
                            </TableCell>
                            <TableCell>{order.order_date}</TableCell>
                            <TableCell>{order.booker?.name}</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {order.items?.length ?? 0}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(order.total)}
                            </TableCell>
                            <TableCell>
                                <OrderStatusBadge order={order} />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
