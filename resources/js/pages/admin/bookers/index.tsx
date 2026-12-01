import BookerController from '@/actions/App/Http/Controllers/Admin/BookerController';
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
import { index } from '@/routes/admin/bookers';
import type { Booker, Paginated } from '@/types';

export default function BookersIndex({
    bookers,
    filters,
}: {
    bookers: Paginated<Booker>;
    filters: { search: string };
}) {
    const can = useCan();

    return (
        <IndexPage
            title="Bookers"
            description="Order-takers who visit on fixed days and take orders for their brands"
            createHref={
                can('catalog.manage') ? BookerController.create() : null
            }
            createLabel="Add booker"
            searchUrl={index.url()}
            search={filters.search}
            paginator={bookers}
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead>Visit days</TableHead>
                        <TableHead>Brands</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {bookers.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={6}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No bookers yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {bookers.data.map((item) => (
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
                            <TableCell>
                                {item.visit_day_names.join(', ')}
                            </TableCell>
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
                                            ? BookerController.edit(item.id)
                                            : undefined
                                    }
                                    deleteUrl={BookerController.destroy.url(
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

BookersIndex.layout = {
    breadcrumbs: [{ title: 'Bookers', href: index() }],
};
