import { CircleCheck, PackageCheck, Tags, Truck } from 'lucide-react';
import SupplierController from '@/actions/App/Http/Controllers/Admin/SupplierController';
import EmptyRow from '@/components/admin/empty-row';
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
import { index } from '@/routes/admin/suppliers';
import type { Paginated, Supplier } from '@/types';

type Stats = {
    total: number;
    active: number;
    brands_covered: number;
    deliveries_this_month: number;
};

export default function SuppliersIndex({
    suppliers,
    filters,
    stats,
}: {
    suppliers: Paginated<Supplier>;
    filters: { search: string };
    stats: Stats;
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Suppliers"
            description="Delivery people and distributors who bring stock for their brands."
            createHref={
                can('catalog.manage') ? SupplierController.create() : null
            }
            createLabel="Add supplier"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name, company or phone…"
            paginator={suppliers}
            stats={
                <StatGrid>
                    <StatCard
                        label="Suppliers"
                        value={stats.total}
                        icon={Truck}
                    />
                    <StatCard
                        label="Active"
                        value={stats.active}
                        icon={CircleCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Brands covered"
                        value={stats.brands_covered}
                        icon={Tags}
                    />
                    <StatCard
                        label="Deliveries this month"
                        value={stats.deliveries_this_month}
                        icon={PackageCheck}
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead>Brands</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {suppliers.data.length === 0 && (
                        <EmptyRow colSpan={5}>No suppliers found.</EmptyRow>
                    )}
                    {suppliers.data.map((supplier) => (
                        <TableRow key={supplier.id}>
                            <TableCell>
                                <div className="font-medium">
                                    {supplier.name}
                                </div>
                                {supplier.company && (
                                    <div className="text-xs text-muted-foreground">
                                        {supplier.company}
                                    </div>
                                )}
                            </TableCell>
                            <TableCell>{supplier.phone ?? '—'}</TableCell>
                            <TableCell className="whitespace-normal">
                                {supplier.brands
                                    ?.map((b) => b.name)
                                    .join(', ') || (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                )}
                            </TableCell>
                            <TableCell>
                                <StatusBadge active={supplier.is_active} />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={supplier.name}
                                    editHref={
                                        can('catalog.manage')
                                            ? SupplierController.edit(
                                                  supplier.id,
                                              )
                                            : undefined
                                    }
                                    deleteUrl={SupplierController.destroy.url(
                                        supplier.id,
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
