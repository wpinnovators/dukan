import { Link } from '@inertiajs/react';
import { ClipboardList, Package } from 'lucide-react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import EntityAvatar from '@/components/admin/entity-avatar';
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
import { index } from '@/routes/admin/deliveries';
import type { Delivery } from '@/types';

export default function DeliveryShow({ delivery }: { delivery: Delivery }) {
    return (
        <DetailPage
            title={`Delivery #${delivery.id}`}
            description={[
                `Received ${delivery.received_on}`,
                delivery.supplier?.name && `from ${delivery.supplier.name}`,
                delivery.invoice_no && `invoice ${delivery.invoice_no}`,
                delivery.received_by && `by ${delivery.received_by.name}`,
            ]
                .filter(Boolean)
                .join(' · ')}
            breadcrumbs={[
                { title: 'Deliveries', href: index() },
                {
                    title: `Delivery #${delivery.id}`,
                    href: DeliveryController.show(delivery.id),
                },
            ]}
            actions={
                delivery.purchase_order_id ? (
                    <Button variant="outline" asChild>
                        <Link
                            href={PurchaseOrderController.show(
                                delivery.purchase_order_id,
                            )}
                        >
                            <ClipboardList /> View order #
                            {delivery.purchase_order_id}
                        </Link>
                    </Button>
                ) : undefined
            }
        >
            <Panel title="Items">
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
                            <TableCell colSpan={3}>Total</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(delivery.total)}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                </Table>
            </Panel>
            {delivery.note && (
                <p className="text-sm text-muted-foreground">
                    Note: {delivery.note}
                </p>
            )}
        </DetailPage>
    );
}
