import { Link } from '@inertiajs/react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import IndexPage from '@/components/admin/index-page';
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

export default function DeliveriesIndex({
    deliveries,
}: {
    deliveries: Paginated<Delivery>;
}) {
    return (
        <IndexPage
            title="Deliveries"
            description="Stock received from suppliers. Each delivery adds stock and a bill to the brand's payable."
            createHref={DeliveryController.create()}
            createLabel="Receive stock"
            paginator={deliveries}
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>#</TableHead>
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
                        <TableRow>
                            <TableCell
                                colSpan={7}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No deliveries yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {deliveries.data.map((delivery) => (
                        <TableRow key={delivery.id}>
                            <TableCell>
                                <Link
                                    href={DeliveryController.show(delivery.id)}
                                    className="font-medium underline-offset-4 hover:underline"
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
                                {delivery.purchase_order_id
                                    ? `#${delivery.purchase_order_id}`
                                    : '—'}
                            </TableCell>
                            <TableCell>
                                {delivery.received_by?.name ?? '—'}
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(delivery.total)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}

DeliveriesIndex.layout = {
    breadcrumbs: [{ title: 'Deliveries', href: index() }],
};
