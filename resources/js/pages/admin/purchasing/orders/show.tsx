import { Head, Link, router } from '@inertiajs/react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import OrderStatusBadge from '@/components/admin/order-status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/purchase-orders';
import type { Delivery, PurchaseOrder } from '@/types';

export default function OrderShow({
    order,
    deliveries,
}: {
    order: PurchaseOrder;
    deliveries: Delivery[];
}) {
    const isOpen =
        order.status === 'ordered' || order.status === 'partially_received';

    function cancel() {
        if (confirm(`Cancel order #${order.id}?`)) {
            router.post(PurchaseOrderController.cancel.url(order.id));
        }
    }

    return (
        <>
            <Head title={`Order #${order.id}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <Heading
                            title={`Order #${order.id} — ${order.booker?.name ?? ''}`}
                            description={`Ordered ${order.order_date}${order.expected_date ? ` · expected ${order.expected_date}` : ''}${order.note ? ` · ${order.note}` : ''}`}
                        />
                        <OrderStatusBadge order={order} />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {isOpen && (
                            <Button asChild>
                                <Link
                                    href={DeliveryController.create({
                                        query: { purchase_order_id: order.id },
                                    })}
                                >
                                    Receive delivery
                                </Link>
                            </Button>
                        )}
                        {order.status === 'ordered' && (
                            <>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={PurchaseOrderController.edit(
                                            order.id,
                                        )}
                                    >
                                        Edit
                                    </Link>
                                </Button>
                                <Button variant="ghost" onClick={cancel}>
                                    Cancel order
                                </Button>
                            </>
                        )}
                    </div>
                </div>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Product</TableHead>
                            <TableHead className="text-right">
                                Ordered
                            </TableHead>
                            <TableHead className="text-right">
                                Received
                            </TableHead>
                            <TableHead className="text-right">
                                Cost / unit
                            </TableHead>
                            <TableHead className="text-right">
                                Line total
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {order.items?.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell>{item.product?.name}</TableCell>
                                <TableCell className="text-right">
                                    {item.quantity_units}{' '}
                                    {item.product?.unit?.name}
                                </TableCell>
                                <TableCell
                                    className={`text-right ${item.outstanding_units > 0 && order.status !== 'ordered' ? 'text-amber-600' : ''}`}
                                >
                                    {item.received_units}
                                </TableCell>
                                <TableCell className="text-right">
                                    {formatPkr(item.unit_cost)}
                                </TableCell>
                                <TableCell className="text-right">
                                    {formatPkr(item.line_total)}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                    <TableFooter>
                        <TableRow>
                            <TableCell colSpan={4}>Total</TableCell>
                            <TableCell className="text-right">
                                {formatPkr(order.total)}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                </Table>

                <Heading variant="small" title="Deliveries" />
                {deliveries.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nothing received yet.
                    </p>
                ) : (
                    <ul className="divide-y rounded-md border text-sm">
                        {deliveries.map((delivery) => (
                            <li
                                key={delivery.id}
                                className="flex justify-between px-3 py-2"
                            >
                                <Link
                                    href={DeliveryController.show(delivery.id)}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {delivery.received_on} ·{' '}
                                    {delivery.supplier?.name ?? 'Supplier'}
                                    {delivery.invoice_no &&
                                        ` · ${delivery.invoice_no}`}
                                </Link>
                                <span>{formatPkr(delivery.total)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

OrderShow.layout = {
    breadcrumbs: [{ title: 'Purchase orders', href: index() }],
};
