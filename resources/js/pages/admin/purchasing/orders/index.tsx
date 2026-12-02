import { Link } from '@inertiajs/react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import IndexPage from '@/components/admin/index-page';
import OrderStatusBadge from '@/components/admin/order-status-badge';
import { Button } from '@/components/ui/button';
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

const statusFilters = [
    { value: '', label: 'All' },
    { value: 'open', label: 'Open' },
    { value: 'received', label: 'Received' },
    { value: 'cancelled', label: 'Cancelled' },
];

export default function OrdersIndex({
    orders,
    filters,
}: {
    orders: Paginated<PurchaseOrder>;
    filters: { status: string };
}) {
    return (
        <IndexPage
            title="Purchase orders"
            description="Orders placed with bookers. Receive a delivery against an order to add the stock."
            createHref={PurchaseOrderController.create()}
            createLabel="New order"
            paginator={orders}
        >
            <div className="flex flex-wrap gap-2">
                {statusFilters.map((filter) => (
                    <Button
                        key={filter.value}
                        size="sm"
                        variant={
                            filters.status === filter.value
                                ? 'secondary'
                                : 'outline'
                        }
                        asChild
                    >
                        <Link
                            href={index({
                                query: filter.value
                                    ? { status: filter.value }
                                    : {},
                            })}
                        >
                            {filter.label}
                        </Link>
                    </Button>
                ))}
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>#</TableHead>
                        <TableHead>Date</TableHead>
                        <TableHead>Booker</TableHead>
                        <TableHead className="text-right">Items</TableHead>
                        <TableHead className="text-right">Total</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {orders.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={6}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No orders yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {orders.data.map((order) => (
                        <TableRow key={order.id}>
                            <TableCell>
                                <Link
                                    href={PurchaseOrderController.show(
                                        order.id,
                                    )}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    #{order.id}
                                </Link>
                            </TableCell>
                            <TableCell>{order.order_date}</TableCell>
                            <TableCell>{order.booker?.name}</TableCell>
                            <TableCell className="text-right">
                                {order.items?.length ?? 0}
                            </TableCell>
                            <TableCell className="text-right">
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

OrdersIndex.layout = {
    breadcrumbs: [{ title: 'Purchase orders', href: index() }],
};
