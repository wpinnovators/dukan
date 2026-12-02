import { Link } from '@inertiajs/react';
import { CalendarClock, Coins, PackageCheck, Truck } from 'lucide-react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import EmptyRow from '@/components/admin/empty-row';
import IndexPage from '@/components/admin/index-page';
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
import { index } from '@/routes/admin/deliveries';
import type { Delivery, Paginated } from '@/types';

type Stats = {
    this_month: number;
    this_month_total: number;
    today: number;
    last_received_on: string | null;
};

export default function DeliveriesIndex({
    deliveries,
    stats,
}: {
    deliveries: Paginated<Delivery>;
    stats: Stats;
}) {
    return (
        <IndexPage
            title="Deliveries"
            description="Stock received from suppliers. Each delivery adds stock and a bill to the brand's payable."
            breadcrumbs={[{ title: 'Deliveries', href: index() }]}
            createHref={DeliveryController.create()}
            createLabel="Receive stock"
            paginator={deliveries}
            stats={
                <StatGrid>
                    <StatCard
                        label="Deliveries this month"
                        value={stats.this_month}
                        icon={Truck}
                    />
                    <StatCard
                        label="Received this month"
                        value={formatPkr(stats.this_month_total)}
                        icon={Coins}
                        tone="success"
                    />
                    <StatCard
                        label="Received today"
                        value={stats.today}
                        icon={PackageCheck}
                    />
                    <StatCard
                        label="Last delivery"
                        value={stats.last_received_on ?? '—'}
                        icon={CalendarClock}
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Delivery</TableHead>
                        <TableHead>Received</TableHead>
                        <TableHead>Supplier</TableHead>
                        <TableHead>Invoice</TableHead>
                        <TableHead>Order</TableHead>
                        <TableHead>By</TableHead>
                        <TableHead className="text-right">Total</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {deliveries.data.length === 0 && (
                        <EmptyRow colSpan={7}>No deliveries yet.</EmptyRow>
                    )}
                    {deliveries.data.map((delivery) => (
                        <TableRow key={delivery.id}>
                            <TableCell>
                                <Link
                                    href={DeliveryController.show(delivery.id)}
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    #{delivery.id}
                                </Link>
                            </TableCell>
                            <TableCell>{delivery.received_on}</TableCell>
                            <TableCell>
                                {delivery.supplier?.name ?? '—'}
                            </TableCell>
                            <TableCell>{delivery.invoice_no ?? '—'}</TableCell>
                            <TableCell>
                                {delivery.purchase_order_id ? (
                                    <Link
                                        href={PurchaseOrderController.show(
                                            delivery.purchase_order_id,
                                        )}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        #{delivery.purchase_order_id}
                                    </Link>
                                ) : (
                                    '—'
                                )}
                            </TableCell>
                            <TableCell>
                                {delivery.received_by?.name ?? '—'}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(delivery.total)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
