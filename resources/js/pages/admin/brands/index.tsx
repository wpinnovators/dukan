import { CircleCheck, Package, Tags, UserX } from 'lucide-react';
import BrandController from '@/actions/App/Http/Controllers/Admin/BrandController';
import EmptyRow from '@/components/admin/empty-row';
import { EntityCell } from '@/components/admin/entity-avatar';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import StatusBadge from '@/components/admin/status-badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useCan } from '@/hooks/use-can';
import { index } from '@/routes/admin/brands';
import type { Brand, Paginated } from '@/types';

type Stats = {
    total: number;
    active: number;
    products: number;
    without_booker: number;
};

export default function BrandsIndex({
    brands,
    filters,
    stats,
}: {
    brands: Paginated<Brand>;
    filters: { search: string };
    stats: Stats;
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Brands"
            description="Companies whose products the shop sells, with the bookers and suppliers who serve them."
            createHref={can('catalog.manage') ? BrandController.create() : null}
            createLabel="Add brand"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search brand, company or phone…"
            paginator={brands}
            stats={
                <StatGrid>
                    <StatCard label="Brands" value={stats.total} icon={Tags} />
                    <StatCard
                        label="Active"
                        value={stats.active}
                        icon={CircleCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Active products"
                        value={stats.products}
                        icon={Package}
                    />
                    <StatCard
                        label="Without a booker"
                        value={stats.without_booker}
                        icon={UserX}
                        tone={stats.without_booker > 0 ? 'warning' : 'default'}
                        hint="Link a booker so they appear in “What to order”"
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Brand</TableHead>
                        <TableHead>Bookers</TableHead>
                        <TableHead>Suppliers</TableHead>
                        <TableHead className="text-right">Products</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {brands.data.length === 0 && (
                        <EmptyRow colSpan={6}>No brands found.</EmptyRow>
                    )}
                    {brands.data.map((brand) => (
                        <TableRow key={brand.id}>
                            <TableCell>
                                <EntityCell
                                    src={brand.logo_url}
                                    name={brand.name}
                                    icon={Tags}
                                    shape="square"
                                    secondary={
                                        brand.company &&
                                        brand.company !== brand.name
                                            ? brand.company
                                            : undefined
                                    }
                                />
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {brand.bookers
                                    ?.map((b) => b.name)
                                    .join(', ') || (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                )}
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {brand.suppliers
                                    ?.map((s) => s.name)
                                    .join(', ') || (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                )}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {brand.products_count ?? 0}
                            </TableCell>
                            <TableCell>
                                <StatusBadge active={brand.is_active} />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={brand.name}
                                    editHref={
                                        can('catalog.manage')
                                            ? BrandController.edit(brand.id)
                                            : undefined
                                    }
                                    deleteUrl={BrandController.destroy.url(
                                        brand.id,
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
