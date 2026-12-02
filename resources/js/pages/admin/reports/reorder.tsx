import { Head, Link, router } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { formatPkr, formatStock } from '@/lib/format';
import { reorder } from '@/routes/admin/reports';
import type { ReorderGroup } from '@/types';

export default function ReorderReport({
    date,
    weekday,
    groups,
}: {
    date: string;
    weekday: string;
    groups: ReorderGroup[];
}) {
    const can = useCan();

    return (
        <>
            <Head title="What to order" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <Heading
                        title={`What to order — ${weekday}`}
                        description="Based on boxes opened and items taken home in the last 4 weeks, stock on hand, and what's already on order."
                    />
                    <label className="grid gap-1 text-sm">
                        Visit date
                        <Input
                            type="date"
                            value={date}
                            onChange={(event) =>
                                router.get(
                                    reorder.url(),
                                    { date: event.target.value },
                                    { preserveState: true },
                                )
                            }
                        />
                    </label>
                </div>

                {groups.length === 0 && (
                    <p className="rounded-md border p-6 text-center text-muted-foreground">
                        No bookers visit on {weekday}.
                    </p>
                )}

                {groups.map((group) => (
                    <Card key={group.booker.id}>
                        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle>{group.booker.name}</CardTitle>
                                <p className="text-sm text-muted-foreground">
                                    {group.booker.brands
                                        ?.map((brand) => brand.name)
                                        .join(', ')}
                                    {' · '}next visit in{' '}
                                    {group.next_visit_in_days} day
                                    {group.next_visit_in_days === 1 ? '' : 's'}
                                </p>
                            </div>
                            {can('purchasing.manage') &&
                                group.items.length > 0 && (
                                    <Button asChild>
                                        <Link
                                            href={PurchaseOrderController.create(
                                                {
                                                    query: {
                                                        booker_id:
                                                            group.booker.id,
                                                    },
                                                },
                                            )}
                                        >
                                            <ShoppingCart /> Create order (
                                            {formatPkr(group.estimated_total)})
                                        </Link>
                                    </Button>
                                )}
                        </CardHeader>
                        <CardContent>
                            {group.items.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nothing needed — stock is enough until the
                                    next visit.
                                </p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Product</TableHead>
                                            <TableHead>In stock</TableHead>
                                            <TableHead className="text-right">
                                                Used / day
                                            </TableHead>
                                            <TableHead className="text-right">
                                                On order
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Order
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Est. cost
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {group.items.map((item) => (
                                            <TableRow key={item.product.id}>
                                                <TableCell className="font-medium">
                                                    {item.product.name}
                                                </TableCell>
                                                <TableCell>
                                                    {formatStock(
                                                        item.stock_units,
                                                        item.loose_pieces,
                                                        item.product.unit?.name,
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {item.daily_usage_units}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {item.pending_units || '—'}
                                                </TableCell>
                                                <TableCell className="text-right font-semibold">
                                                    {item.suggested_units}{' '}
                                                    {item.product.unit?.name}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    {formatPkr(
                                                        item.estimated_cost,
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}

ReorderReport.layout = {
    breadcrumbs: [{ title: 'What to order', href: reorder() }],
};
