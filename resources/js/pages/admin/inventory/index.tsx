import { Form, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    History,
    Package,
    PackageOpen,
    PackageX,
    SlidersHorizontal,
} from 'lucide-react';
import { useState } from 'react';
import InventoryController from '@/actions/App/Http/Controllers/Admin/InventoryController';
import EmptyRow from '@/components/admin/empty-row';
import { EntityCell } from '@/components/admin/entity-avatar';
import FilterSelect from '@/components/admin/filter-select';
import FilterTabs from '@/components/admin/filter-tabs';
import FormField from '@/components/admin/form-field';
import IndexPage from '@/components/admin/index-page';
import OptionSelect from '@/components/admin/option-select';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { formatStock } from '@/lib/format';
import { index, movements } from '@/routes/admin/inventory';
import type { Option, Paginated, Product } from '@/types';

type Stats = {
    total: number;
    low_stock: number;
    out_of_stock: number;
    boxes_opened_today: number;
};

function AdjustDialog({
    product,
    types,
    onClose,
}: {
    product: Product;
    types: Option[];
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Adjust stock — {product.name}</DialogTitle>
                    <DialogDescription>
                        Currently{' '}
                        {formatStock(
                            product.stock_units,
                            product.loose_pieces,
                            product.unit?.name,
                        )}
                        . Use negative numbers to remove stock in an adjustment.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...InventoryController.adjust.form(product.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField label="Type" error={errors.type}>
                                <OptionSelect
                                    name="type"
                                    options={types}
                                    defaultValue="adjustment"
                                />
                            </FormField>
                            <div className="grid grid-cols-2 items-start gap-4">
                                <FormField
                                    label={product.unit?.name ?? 'Units'}
                                    htmlFor="units"
                                    error={errors.units}
                                    hint={`${product.pieces_per_unit} pcs each`}
                                >
                                    <Input
                                        id="units"
                                        name="units"
                                        type="number"
                                        defaultValue={0}
                                    />
                                </FormField>
                                <FormField
                                    label="Loose pieces"
                                    htmlFor="pieces"
                                    error={errors.pieces}
                                >
                                    <Input
                                        id="pieces"
                                        name="pieces"
                                        type="number"
                                        defaultValue={0}
                                    />
                                </FormField>
                            </div>
                            <FormField
                                label="Reason"
                                htmlFor="note"
                                error={errors.note}
                            >
                                <Input
                                    id="note"
                                    name="note"
                                    placeholder="e.g. Monthly stock count, expired, damaged"
                                />
                            </FormField>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function InventoryIndex({
    products,
    filters,
    adjustmentTypes,
    stats,
    brands,
}: {
    products: Paginated<Product>;
    filters: { search: string; low_stock: boolean; brand_id: string };
    adjustmentTypes: Option[];
    stats: Stats;
    brands: Option[];
}) {
    const can = useCan();
    const [adjusting, setAdjusting] = useState<Product | null>(null);
    const query = {
        search: filters.search || undefined,
        brand_id: filters.brand_id || undefined,
    };

    function openBox(product: Product) {
        if (
            confirm(
                `Record 1 ${product.unit?.name ?? 'box'} of ${product.name} opened for sale?`,
            )
        ) {
            router.post(
                InventoryController.openBox.url(),
                { product_id: product.id },
                { preserveScroll: true },
            );
        }
    }

    return (
        <IndexPage
            title="Inventory"
            description="Current stock. Record each box you open for selling — loose pieces are not tracked."
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name or barcode…"
            extraFilters={{
                ...query,
                low_stock: filters.low_stock ? 1 : undefined,
            }}
            paginator={products}
            actions={
                <Button variant="outline" asChild>
                    <Link href={movements()}>
                        <History /> Movement history
                    </Link>
                </Button>
            }
            filters={
                <>
                    <FilterSelect
                        name="brand_id"
                        value={filters.brand_id}
                        options={brands}
                        allLabel="All brands"
                        url={index.url()}
                        query={{
                            ...query,
                            low_stock: filters.low_stock ? 1 : undefined,
                        }}
                    />
                    <FilterTabs
                        items={[
                            {
                                label: 'All',
                                href: index({ query }),
                                active: !filters.low_stock,
                            },
                            {
                                label: 'Low stock',
                                href: index({
                                    query: { ...query, low_stock: 1 },
                                }),
                                active: filters.low_stock,
                                count: stats.low_stock,
                            },
                        ]}
                    />
                </>
            }
            stats={
                <StatGrid>
                    <StatCard
                        label="Active products"
                        value={stats.total}
                        icon={Package}
                    />
                    <StatCard
                        label="Low stock"
                        value={stats.low_stock}
                        icon={AlertTriangle}
                        tone={stats.low_stock > 0 ? 'warning' : 'default'}
                    />
                    <StatCard
                        label="Out of stock"
                        value={stats.out_of_stock}
                        icon={PackageX}
                        tone={stats.out_of_stock > 0 ? 'danger' : 'default'}
                    />
                    <StatCard
                        label="Boxes opened today"
                        value={stats.boxes_opened_today}
                        icon={PackageOpen}
                        tone="success"
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Brand</TableHead>
                        <TableHead>In stock</TableHead>
                        <TableHead className="text-right">Reorder at</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {products.data.length === 0 && (
                        <EmptyRow colSpan={5}>No products found.</EmptyRow>
                    )}
                    {products.data.map((product) => (
                        <TableRow key={product.id}>
                            <TableCell>
                                <EntityCell
                                    src={product.image_url}
                                    name={product.name}
                                    icon={Package}
                                    shape="square"
                                    secondary={`${product.pieces_per_unit} pcs per ${product.unit?.name ?? 'unit'}`}
                                />
                            </TableCell>
                            <TableCell>{product.brand?.name}</TableCell>
                            <TableCell>
                                <div className="flex items-center gap-2">
                                    <span
                                        className={
                                            product.stock_pieces < 0
                                                ? 'text-destructive'
                                                : ''
                                        }
                                    >
                                        {formatStock(
                                            product.stock_units,
                                            product.loose_pieces,
                                            product.unit?.name,
                                        )}
                                    </span>
                                    {product.is_low_stock && (
                                        <Badge variant="destructive">Low</Badge>
                                    )}
                                </div>
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {product.reorder_level_units || '—'}
                            </TableCell>
                            <TableCell>
                                <div className="flex justify-end gap-2">
                                    {can('inventory.open_box') && (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => openBox(product)}
                                        >
                                            <PackageOpen /> Open box
                                        </Button>
                                    )}
                                    {can('inventory.adjust') && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                setAdjusting(product)
                                            }
                                        >
                                            <SlidersHorizontal /> Adjust
                                        </Button>
                                    )}
                                </div>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {adjusting && (
                <AdjustDialog
                    product={adjusting}
                    types={adjustmentTypes}
                    onClose={() => setAdjusting(null)}
                />
            )}
        </IndexPage>
    );
}
