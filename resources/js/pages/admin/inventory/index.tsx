import { Form, Link, router } from '@inertiajs/react';
import { PackageOpen, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import InventoryController from '@/actions/App/Http/Controllers/Admin/InventoryController';
import FormField from '@/components/admin/form-field';
import IndexPage from '@/components/admin/index-page';
import OptionSelect from '@/components/admin/option-select';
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
                            <div className="grid grid-cols-2 gap-4">
                                <FormField
                                    label={`${product.unit?.name ?? 'Units'} (${product.pieces_per_unit} pcs each)`}
                                    htmlFor="units"
                                    error={errors.units}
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
}: {
    products: Paginated<Product>;
    filters: { search: string; low_stock: boolean };
    adjustmentTypes: Option[];
}) {
    const can = useCan();
    const [adjusting, setAdjusting] = useState<Product | null>(null);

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
            extraFilters={{ low_stock: filters.low_stock ? 1 : undefined }}
            paginator={products}
        >
            <div className="flex flex-wrap gap-2">
                <Button
                    variant={filters.low_stock ? 'outline' : 'secondary'}
                    size="sm"
                    asChild
                >
                    <Link href={index()}>All</Link>
                </Button>
                <Button
                    variant={filters.low_stock ? 'secondary' : 'outline'}
                    size="sm"
                    asChild
                >
                    <Link href={index({ query: { low_stock: 1 } })}>
                        Low stock
                    </Link>
                </Button>
                <Button variant="outline" size="sm" asChild>
                    <Link href={movements()}>Movement history</Link>
                </Button>
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Brand</TableHead>
                        <TableHead>In stock</TableHead>
                        <TableHead>Reorder at</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {products.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={5}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No products found.
                            </TableCell>
                        </TableRow>
                    )}
                    {products.data.map((product) => (
                        <TableRow key={product.id}>
                            <TableCell>
                                <div className="font-medium">
                                    {product.name}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {product.pieces_per_unit} pcs per{' '}
                                    {product.unit?.name}
                                </div>
                            </TableCell>
                            <TableCell>{product.brand?.name}</TableCell>
                            <TableCell>
                                <span
                                    className={
                                        product.stock_pieces < 0
                                            ? 'mr-2 text-destructive'
                                            : 'mr-2'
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
                            </TableCell>
                            <TableCell>
                                {product.reorder_level_units || '—'}
                            </TableCell>
                            <TableCell className="space-x-2 text-right">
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
                                        onClick={() => setAdjusting(product)}
                                    >
                                        <SlidersHorizontal /> Adjust
                                    </Button>
                                )}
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

InventoryIndex.layout = {
    breadcrumbs: [{ title: 'Inventory', href: index() }],
};
