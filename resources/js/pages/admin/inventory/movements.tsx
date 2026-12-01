import { router } from '@inertiajs/react';
import IndexPage from '@/components/admin/index-page';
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

export default function InventoryMovements({
    movements,
    filters,
    types,
}: {
    movements: Paginated<StockMovement>;
    filters: Filters;
    types: Option[];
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

    return (
        <IndexPage
            title="Stock movements"
            description="Every change to stock: boxes opened, deliveries, home use and adjustments."
            paginator={movements}
        >
            <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
                <label className="grid gap-1 text-sm">
                    Type
                    <select
                        name="type"
                        defaultValue={filters.type}
                        className="h-9 rounded-md border bg-transparent px-3 text-sm"
                    >
                        <option value="">All types</option>
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>
                </label>
                <label className="grid gap-1 text-sm">
                    From
                    <Input
                        type="date"
                        name="from"
                        defaultValue={filters.from}
                    />
                </label>
                <label className="grid gap-1 text-sm">
                    To
                    <Input type="date" name="to" defaultValue={filters.to} />
                </label>
                {filters.product_id && (
                    <input
                        type="hidden"
                        name="product_id"
                        value={filters.product_id}
                    />
                )}
                <Button type="submit" variant="secondary">
                    Filter
                </Button>
            </form>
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
                        <TableRow>
                            <TableCell
                                colSpan={6}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No movements found.
                            </TableCell>
                        </TableRow>
                    )}
                    {movements.data.map((movement) => {
                        const perUnit = movement.product?.pieces_per_unit ?? 1;
                        const units = movement.quantity_pieces / perUnit;

                        return (
                            <TableRow key={movement.id}>
                                <TableCell>
                                    {new Date(
                                        movement.occurred_at,
                                    ).toLocaleString('en-PK', {
                                        dateStyle: 'medium',
                                        timeStyle: 'short',
                                    })}
                                </TableCell>
                                <TableCell>{movement.product?.name}</TableCell>
                                <TableCell>{movement.type_label}</TableCell>
                                <TableCell
                                    className={`text-right font-medium ${movement.quantity_pieces < 0 ? 'text-destructive' : 'text-green-600'}`}
                                >
                                    {movement.quantity_pieces > 0 ? '+' : ''}
                                    {Number.isInteger(units)
                                        ? `${units} ${movement.product?.unit?.name ?? 'units'}`
                                        : `${movement.quantity_pieces} pcs`}
                                </TableCell>
                                <TableCell>
                                    {movement.user?.name ?? '—'}
                                </TableCell>
                                <TableCell className="whitespace-normal">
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

InventoryMovements.layout = {
    breadcrumbs: [
        { title: 'Inventory', href: index() },
        { title: 'Movements', href: movementsRoute() },
    ],
};
