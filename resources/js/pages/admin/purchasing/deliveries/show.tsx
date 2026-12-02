import { Head, Link } from '@inertiajs/react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import Heading from '@/components/heading';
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
import { index } from '@/routes/admin/deliveries';
import type { Delivery } from '@/types';

export default function DeliveryShow({ delivery }: { delivery: Delivery }) {
    const details = [
        `Received ${delivery.received_on}`,
        delivery.supplier?.name && `from ${delivery.supplier.name}`,
        delivery.invoice_no && `invoice ${delivery.invoice_no}`,
        delivery.received_by && `by ${delivery.received_by.name}`,
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <>
            <Head title={`Delivery #${delivery.id}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={`Delivery #${delivery.id}`}
                    description={details}
                />
                {delivery.purchase_order_id && (
                    <Link
                        href={PurchaseOrderController.show(
                            delivery.purchase_order_id,
                        )}
                        className="text-sm underline underline-offset-4"
                    >
                        View order #{delivery.purchase_order_id}
                    </Link>
                )}
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Product</TableHead>
                            <TableHead className="text-right">
                                Quantity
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
                        {delivery.items?.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell>{item.product?.name}</TableCell>
                                <TableCell className="text-right">
                                    {item.quantity_units}{' '}
                                    {item.product?.unit?.name}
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
                            <TableCell colSpan={3}>Total</TableCell>
                            <TableCell className="text-right">
                                {formatPkr(delivery.total)}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                </Table>
                {delivery.note && (
                    <p className="text-sm text-muted-foreground">
                        Note: {delivery.note}
                    </p>
                )}
            </div>
        </>
    );
}

DeliveryShow.layout = {
    breadcrumbs: [{ title: 'Deliveries', href: index() }],
};
