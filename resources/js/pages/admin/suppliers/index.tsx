import SupplierController from '@/actions/App/Http/Controllers/Admin/SupplierController';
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
import { index } from '@/routes/admin/suppliers';
import type { Supplier, Paginated } from '@/types';

export default function SuppliersIndex({
    suppliers,
    filters,
}: {
    suppliers: Paginated<Supplier>;
    filters: { search: string };
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Suppliers"
            description="Delivery people / distributors who bring stock for their brands"
            createHref={
                can('catalog.manage') ? SupplierController.create() : null
            }
            createLabel="Add supplier"
            searchUrl={index.url()}
            search={filters.search}
            paginator={suppliers}
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Phone</TableHead>

                        <TableHead>Brands</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {suppliers.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={5}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No suppliers yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {suppliers.data.map((item) => (
                        <TableRow key={item.id}>
                            <TableCell>
                                <div className="font-medium">{item.name}</div>
                                {item.company && (
                                    <div className="text-xs text-muted-foreground">
                                        {item.company}
                                    </div>
                                )}
                            </TableCell>
                            <TableCell>{item.phone ?? '—'}</TableCell>

                            <TableCell className="whitespace-normal">
                                {item.brands?.map((b) => b.name).join(', ') ||
                                    '—'}
                            </TableCell>
                            <TableCell>
                                <StatusBadge active={item.is_active} />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={item.name}
                                    editHref={
                                        can('catalog.manage')
                                            ? SupplierController.edit(item.id)
                                            : undefined
                                    }
                                    deleteUrl={SupplierController.destroy.url(
                                        item.id,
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

SuppliersIndex.layout = {
    breadcrumbs: [{ title: 'Suppliers', href: index() }],
};
