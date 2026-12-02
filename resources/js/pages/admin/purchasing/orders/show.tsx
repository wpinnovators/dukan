import { Link, router } from '@inertiajs/react';
import { PackageCheck, Pencil, XCircle, Package } from 'lucide-react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import EntityAvatar from '@/components/admin/entity-avatar';
import OrderStatusBadge from '@/components/admin/order-status-badge';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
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
    const ordered =
        order.items?.reduce((sum, item) => sum + item.quantity_units, 0) ?? 0;
    const received =
        order.items?.reduce((sum, item) => sum + item.received_units, 0) ?? 0;
    const receivedValue = deliveries.reduce(
        (sum, delivery) => sum + Number(delivery.total),
        0,
    );

    function cancel() {
        if (confirm(`Cancel order #${order.id}?`)) {
            router.post(PurchaseOrderController.cancel.url(order.id));
        }
    }

    return (
        <DetailPage
            title={`Order #${order.id}`}
            meta={<OrderStatusBadge order={order} />}
            description={[
                order.booker?.name,
                `ordered ${order.order_date}`,
                order.expected_date && `expected ${order.expected_date}`,
                order.note,
            ]
                .filter(Boolean)
                .join(' · ')}
            breadcrumbs={[
                { title: 'Purchase orders', href: index() },
                {
                    title: `Order #${order.id}`,
                    href: PurchaseOrderController.show(order.id),
                },
            ]}
            actions={
                <>
                    {order.status === 'ordered' && (
                        <>
                            <Button variant="ghost" onClick={cancel}>
                                <XCircle /> Cancel order
                            </Button>
                            <Button variant="outline" asChild>
                                <Link
                                    href={PurchaseOrderController.edit(
                                        order.id,
                                    )}
                                >
                                    <Pencil /> Edit
                                </Link>
                            </Button>
                        </>
                    )}
                    {isOpen && (
                        <Button asChild>
                            <Link
                                href={DeliveryController.create({
                                    query: { purchase_order_id: order.id },
                                })}
                            >
                                <PackageCheck /> Receive delivery
                            </Link>
                        </Button>
                    )}
                </>
            }
        >
            <StatGrid>
                <StatCard label="Order total" value={formatPkr(order.total)} />
                <StatCard label="Units ordered" value={ordered} />
                <StatCard
                    label="Units received"
                    value={`${received} / ${ordered}`}
                    tone={
                        received >= ordered
                            ? 'success'
                            : received > 0
                              ? 'warning'
                              : 'default'
                    }
                />
                <StatCard
                    label="Received value"
                    value={formatPkr(receivedValue)}
                />
            </StatGrid>

            <Panel title="Items">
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
                                <TableCell className="font-medium">
                                    <div className="flex items-center gap-2">
                                        <EntityAvatar
                                            src={item.product?.image_url}
                                            name={item.product?.name ?? ''}
                                            icon={Package}
                                            shape="square"
                                            size="sm"
                                        />
                                        {item.product?.name}
                                    </div>
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {item.quantity_units}{' '}
                                    {item.product?.unit?.name}
                                </TableCell>
                                <TableCell
                                    className={`text-right tabular-nums ${item.outstanding_units > 0 && order.status !== 'ordered' ? 'text-amber-600' : ''}`}
                                >
                                    {item.received_units}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatPkr(item.unit_cost)}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatPkr(item.line_total)}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                    <TableFooter>
                        <TableRow>
                            <TableCell colSpan={4}>Total</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(order.total)}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                </Table>
            </Panel>

            <Panel title="Deliveries">
                {deliveries.length === 0 ? (
                    <p className="p-6 text-center text-sm text-muted-foreground">
                        Nothing received yet.
                    </p>
                ) : (
                    <ul className="divide-y text-sm">
                        {deliveries.map((delivery) => (
                            <li
                                key={delivery.id}
                                className="flex items-center justify-between px-4 py-3"
                            >
                                <Link
                                    href={DeliveryController.show(delivery.id)}
                                    className="text-primary underline-offset-4 hover:underline"
                                >
                                    Delivery #{delivery.id} ·{' '}
                                    {delivery.received_on}
                                    {delivery.supplier &&
                                        ` · ${delivery.supplier.name}`}
                                    {delivery.invoice_no &&
                                        ` · ${delivery.invoice_no}`}
                                </Link>
                                <span className="tabular-nums">
                                    {formatPkr(delivery.total)}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </DetailPage>
    );
}
