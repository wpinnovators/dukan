import { Link } from '@inertiajs/react';
import ProductController from '@/actions/App/Http/Controllers/Admin/ProductController';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { index } from '@/routes/admin/products';
import type { Option, Paginated, Product } from '@/types';

export default function ProductsIndex({
    products,
    filters,
}: {
    products: Paginated<Product>;
    filters: { search: string; brand_id: string; low_stock: boolean };
    options: { brands: Option[] };
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Products"
            description="Items, barcodes, prices and current stock"
            createHref={
                can('catalog.manage') ? ProductController.create() : null
            }
            createLabel="Add product"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name or barcode…"
            extraFilters={{ low_stock: filters.low_stock ? 1 : undefined }}
            paginator={products}
        >
            <div className="flex gap-2">
                <Button
                    variant={filters.low_stock ? 'outline' : 'secondary'}
                    size="sm"
                    asChild
                >
                    <Link href={index({ query: { search: filters.search } })}>
                        All
                    </Link>
                </Button>
                <Button
                    variant={filters.low_stock ? 'secondary' : 'outline'}
                    size="sm"
                    asChild
                >
                    <Link
                        href={index({
                            query: { search: filters.search, low_stock: 1 },
                        })}
                    >
                        Low stock
                    </Link>
                </Button>
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Product</TableHead>
                        <TableHead>Brand</TableHead>
                        <TableHead>Pack</TableHead>
                        <TableHead className="text-right">
                            Cost / unit
                        </TableHead>
                        <TableHead className="text-right">Price / pc</TableHead>
                        <TableHead>Stock</TableHead>
                        <TableHead />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {products.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={7}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No products found.
                            </TableCell>
                        </TableRow>
                    )}
                    {products.data.map((product) => (
                        <TableRow
                            key={product.id}
                            className={product.is_active ? '' : 'opacity-60'}
                        >
                            <TableCell>
                                <div className="font-medium">
                                    {product.name}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {[product.name_ur, product.barcode]
                                        .filter(Boolean)
                                        .join(' · ') || '—'}
                                </div>
                            </TableCell>
                            <TableCell>{product.brand?.name}</TableCell>
                            <TableCell>
                                {product.pieces_per_unit} pcs /{' '}
                                {product.unit?.name}
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(product.cost_price)}
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(product.sale_price)}
                            </TableCell>
                            <TableCell>
                                <span className="mr-2">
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
                                <RowActions
                                    label={product.name}
                                    editHref={
                                        can('catalog.manage')
                                            ? ProductController.edit(product.id)
                                            : undefined
                                    }
                                    deleteUrl={ProductController.destroy.url(
                                        product.id,
                                    )}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: index() }],
};
