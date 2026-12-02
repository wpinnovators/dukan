import { AlertTriangle, Coins, Package, PackageX } from 'lucide-react';
import ProductController from '@/actions/App/Http/Controllers/Admin/ProductController';
import EmptyRow from '@/components/admin/empty-row';
import { EntityCell } from '@/components/admin/entity-avatar';
import FilterSelect from '@/components/admin/filter-select';
import FilterTabs from '@/components/admin/filter-tabs';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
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

type Stats = {
    total: number;
    low_stock: number;
    out_of_stock: number;
    boxes_opened_today: number;
    stock_value: number | null;
};

export default function ProductsIndex({
    products,
    filters,
    options,
    stats,
}: {
    products: Paginated<Product>;
    filters: { search: string; brand_id: string; low_stock: boolean };
    options: { brands: Option[] };
    stats: Stats;
}) {
    const can = useCan();
    const query = {
        search: filters.search || undefined,
        brand_id: filters.brand_id || undefined,
    };

    return (
        <IndexPage
            title="Products"
            description="Items, barcodes, prices and current stock."
            createHref={
                can('catalog.manage') ? ProductController.create() : null
            }
            createLabel="Add product"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name or barcode…"
            extraFilters={{
                brand_id: filters.brand_id || undefined,
                low_stock: filters.low_stock ? 1 : undefined,
            }}
            paginator={products}
            filters={
                <>
                    <FilterSelect
                        name="brand_id"
                        value={filters.brand_id}
                        options={options.brands}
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
                    {stats.stock_value !== null ? (
                        <StatCard
                            label="Stock value (cost)"
                            value={formatPkr(stats.stock_value)}
                            icon={Coins}
                            tone="success"
                        />
                    ) : (
                        <StatCard
                            label="Boxes opened today"
                            value={stats.boxes_opened_today}
                            icon={Package}
                        />
                    )}
                </StatGrid>
            }
        >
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
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {products.data.length === 0 && (
                        <EmptyRow colSpan={7}>No products found.</EmptyRow>
                    )}
                    {products.data.map((product) => {
                        const details = [product.name_ur, product.barcode]
                            .filter(Boolean)
                            .join(' · ');

                        return (
                            <TableRow
                                key={product.id}
                                className={
                                    product.is_active ? '' : 'opacity-60'
                                }
                            >
                                <TableCell>
                                    <EntityCell
                                        src={product.image_url}
                                        name={product.name}
                                        icon={Package}
                                        shape="square"
                                        secondary={details || undefined}
                                    >
                                        {product.name}
                                        {!product.is_active && (
                                            <Badge
                                                variant="outline"
                                                className="ml-2"
                                            >
                                                Inactive
                                            </Badge>
                                        )}
                                    </EntityCell>
                                </TableCell>
                                <TableCell>{product.brand?.name}</TableCell>
                                <TableCell className="text-muted-foreground">
                                    {product.pieces_per_unit} pcs /{' '}
                                    {product.unit?.name}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatPkr(product.cost_price)}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatPkr(product.sale_price)}
                                </TableCell>
                                <TableCell>
                                    <div className="flex items-center gap-2">
                                        <span
                                            className={
                                                product.stock_pieces <= 0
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
                                            <Badge variant="destructive">
                                                Low
                                            </Badge>
                                        )}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <RowActions
                                        label={product.name}
                                        editHref={
                                            can('catalog.manage')
                                                ? ProductController.edit(
                                                      product.id,
                                                  )
                                                : undefined
                                        }
                                        deleteUrl={ProductController.destroy.url(
                                            product.id,
                                        )}
                                    />
                                </TableCell>
                            </TableRow>
                        );
                    })}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
