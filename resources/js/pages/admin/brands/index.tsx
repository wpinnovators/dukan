import BrandController from '@/actions/App/Http/Controllers/Admin/BrandController';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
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

export default function BrandsIndex({
    brands,
    filters,
}: {
    brands: Paginated<Brand>;
    filters: { search: string };
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Brands"
            description="Companies whose products the shop sells, with their bookers and suppliers"
            createHref={can('catalog.manage') ? BrandController.create() : null}
            createLabel="Add brand"
            searchUrl={index.url()}
            search={filters.search}
            paginator={brands}
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Brand</TableHead>
                        <TableHead>Bookers</TableHead>
                        <TableHead>Suppliers</TableHead>
                        <TableHead className="text-right">Products</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {brands.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={6}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No brands yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {brands.data.map((brand) => (
                        <TableRow key={brand.id}>
                            <TableCell>
                                <div className="font-medium">{brand.name}</div>
                                {brand.company && (
                                    <div className="text-xs text-muted-foreground">
                                        {brand.company}
                                    </div>
                                )}
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {brand.bookers?.map((b) => b.name).join(', ') ||
                                    '—'}
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {brand.suppliers
                                    ?.map((s) => s.name)
                                    .join(', ') || '—'}
                            </TableCell>
                            <TableCell className="text-right">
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

BrandsIndex.layout = {
    breadcrumbs: [{ title: 'Brands', href: index() }],
};
