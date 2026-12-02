import { Link, router } from '@inertiajs/react';
import {
    ClipboardList,
    Coins,
    PackageSearch,
    ShoppingCart,
    Package,
} from 'lucide-react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import EntityAvatar from '@/components/admin/entity-avatar';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
    const items = groups.reduce((sum, group) => sum + group.items.length, 0);
    const total = groups.reduce((sum, group) => sum + group.estimated_total, 0);

    return (
        <DetailPage
            title={`What to order — ${weekday}`}
            description="Based on boxes opened and items taken home in the last 4 weeks, stock on hand, and what's already on order."
            breadcrumbs={[{ title: 'What to order', href: reorder() }]}
            actions={
                <label className="flex items-center gap-2 text-sm">
                    Visit date
                    <Input
                        type="date"
                        value={date}
                        className="w-44"
                        onChange={(event) =>
                            router.get(
                                reorder.url(),
                                { date: event.target.value },
                                { preserveState: true },
                            )
                        }
                    />
                </label>
            }
        >
            <StatGrid>
                <StatCard
                    label="Bookers visiting"
                    value={groups.length}
                    icon={ClipboardList}
                />
                <StatCard
                    label="Products to order"
                    value={items}
                    icon={PackageSearch}
                    tone={items > 0 ? 'warning' : 'default'}
                />
                <StatCard
                    label="Estimated cost"
                    value={formatPkr(total)}
                    icon={Coins}
                />
                <StatCard
                    label="Bookers with nothing needed"
                    value={
                        groups.filter((group) => group.items.length === 0)
                            .length
                    }
                    icon={ShoppingCart}
                    tone="success"
                />
            </StatGrid>

            {groups.length === 0 && (
                <p className="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                    No bookers visit on {weekday}.
                </p>
            )}

            {groups.map((group) => (
                <Panel
                    key={group.booker.id}
                    title={group.booker.name}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-sm text-muted-foreground">
                                {group.booker.brands
                                    ?.map((brand) => brand.name)
                                    .join(', ')}
                            </span>
                            <Badge variant="outline">
                                next visit in {group.next_visit_in_days} day
                                {group.next_visit_in_days === 1 ? '' : 's'}
                            </Badge>
                            {can('purchasing.manage') &&
                                group.items.length > 0 && (
                                    <Button size="sm" asChild>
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
                        </div>
                    }
                >
                    {group.items.length === 0 ? (
                        <p className="p-6 text-center text-sm text-muted-foreground">
                            Nothing needed — stock is enough until the next
                            visit.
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
                                            <div className="flex items-center gap-2">
                                                <EntityAvatar
                                                    src={item.product.image_url}
                                                    name={
                                                        item.product.name ?? ''
                                                    }
                                                    icon={Package}
                                                    shape="square"
                                                    size="sm"
                                                />
                                                {item.product.name}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {formatStock(
                                                item.stock_units,
                                                item.loose_pieces,
                                                item.product.unit?.name,
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {item.daily_usage_units}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {item.pending_units || '—'}
                                        </TableCell>
                                        <TableCell className="text-right font-semibold tabular-nums">
                                            {item.suggested_units}{' '}
                                            {item.product.unit?.name}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatPkr(item.estimated_cost)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </Panel>
            ))}
        </DetailPage>
    );
}
