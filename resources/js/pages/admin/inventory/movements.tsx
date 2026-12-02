import { router } from '@inertiajs/react';
import {
    Home,
    PackageCheck,
    PackageOpen,
    SlidersHorizontal,
} from 'lucide-react';
import EmptyRow from '@/components/admin/empty-row';
import IndexPage from '@/components/admin/index-page';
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
import { index, movements as movementsRoute } from '@/routes/admin/inventory';
import type { Option, Paginated, StockMovement } from '@/types';

type Filters = { type: string; from: string; to: string; product_id: string };

type Stats = {
    boxes_opened: number;
    units_received: number;
    home_use_entries: number;
    adjustments: number;
};

export default function InventoryMovements({
    movements,
    filters,
    types,
    stats,
}: {
    movements: Paginated<StockMovement>;
    filters: Filters;
    types: Option[];
    stats: Stats;
}) {
    function submit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const data = Object.fromEntries(
            [...new FormData(event.currentTarget).entries()].filter(
                ([, value]) => value !== '',
            ),
        );
        router.get(movementsRoute.url(), data, { preserveState: true });
    }

    const period = filters.from || filters.to ? 'in this period' : 'this month';

    return (
        <IndexPage
            title="Stock movements"
            description="Every change to stock: boxes opened, deliveries, home use and adjustments."
            breadcrumbs={[
                { title: 'Inventory', href: index() },
                { title: 'Movements', href: movementsRoute() },
            ]}
            paginator={movements}
            stats={
                <StatGrid>
                    <StatCard
                        label="Boxes opened"
                        value={stats.boxes_opened}
                        hint={period}
                        icon={PackageOpen}
                    />
                    <StatCard
                        label="Units received"
                        value={stats.units_received}
                        hint={period}
                        icon={PackageCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Home use entries"
                        value={stats.home_use_entries}
                        hint={period}
                        icon={Home}
                    />
                    <StatCard
                        label="Adjustments & returns"
                        value={stats.adjustments}
                        hint={period}
                        icon={SlidersHorizontal}
                        tone={stats.adjustments > 0 ? 'warning' : 'default'}
                    />
                </StatGrid>
            }
            filters={
                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-center gap-2"
                >
                    <select
                        name="type"
                        aria-label="Movement type"
                        defaultValue={filters.type}
                        className="h-9 rounded-md border bg-background px-3 text-sm shadow-xs"
                    >
                        <option value="">All types</option>
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="date"
                        name="from"
                        aria-label="From"
                        defaultValue={filters.from}
                        className="w-40"
                    />
                    <span className="text-sm text-muted-foreground">to</span>
                    <Input
                        type="date"
                        name="to"
                        aria-label="To"
                        defaultValue={filters.to}
                        className="w-40"
                    />
                    {filters.product_id && (
                        <input
                            type="hidden"
                            name="product_id"
                            value={filters.product_id}
                        />
                    )}
                    <Button type="submit" variant="secondary">
                        Apply
                    </Button>
                </form>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>When</TableHead>
                        <TableHead>Product</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead className="text-right">Change</TableHead>
                        <TableHead>By</TableHead>
                        <TableHead>Note</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {movements.data.length === 0 && (
                        <EmptyRow colSpan={6}>No movements found.</EmptyRow>
                    )}
                    {movements.data.map((movement) => {
                        const perUnit = movement.product?.pieces_per_unit ?? 1;
                        const units = movement.quantity_pieces / perUnit;

                        return (
                            <TableRow key={movement.id}>
                                <TableCell className="text-muted-foreground">
                                    {new Date(
                                        movement.occurred_at,
                                    ).toLocaleString('en-PK', {
                                        dateStyle: 'medium',
                                        timeStyle: 'short',
                                    })}
                                </TableCell>
                                <TableCell className="font-medium">
                                    {movement.product?.name}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline">
                                        {movement.type_label}
                                    </Badge>
                                </TableCell>
                                <TableCell
                                    className={`text-right font-medium tabular-nums ${movement.quantity_pieces < 0 ? 'text-destructive' : 'text-green-600'}`}
                                >
                                    {movement.quantity_pieces > 0 ? '+' : ''}
                                    {Number.isInteger(units)
                                        ? `${units} ${movement.product?.unit?.name ?? 'units'}`
                                        : `${movement.quantity_pieces} pcs`}
                                </TableCell>
                                <TableCell>
                                    {movement.user?.name ?? '—'}
                                </TableCell>
                                <TableCell className="whitespace-normal text-muted-foreground">
                                    {movement.note ?? ''}
                                </TableCell>
                            </TableRow>
                        );
                    })}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
