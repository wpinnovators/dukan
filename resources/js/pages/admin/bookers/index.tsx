import { CalendarCheck, CircleCheck, ClipboardList, Tags } from 'lucide-react';
import BookerController from '@/actions/App/Http/Controllers/Admin/BookerController';
import EmptyRow from '@/components/admin/empty-row';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import StatusBadge from '@/components/admin/status-badge';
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
import { index } from '@/routes/admin/bookers';
import type { Booker, Paginated } from '@/types';

type Stats = {
    total: number;
    active: number;
    visiting_today: number;
    brands_covered: number;
};

export default function BookersIndex({
    bookers,
    filters,
    stats,
}: {
    bookers: Paginated<Booker>;
    filters: { search: string };
    stats: Stats;
}) {
    const can = useCan();
    const today = new Date().getDay();

    return (
        <IndexPage
            title="Bookers"
            description="Order-takers who visit on fixed days and take orders for their brands."
            createHref={
                can('catalog.manage') ? BookerController.create() : null
            }
            createLabel="Add booker"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name, company or phone…"
            paginator={bookers}
            stats={
                <StatGrid>
                    <StatCard
                        label="Bookers"
                        value={stats.total}
                        icon={ClipboardList}
                    />
                    <StatCard
                        label="Active"
                        value={stats.active}
                        icon={CircleCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Visiting today"
                        value={stats.visiting_today}
                        icon={CalendarCheck}
                        tone="warning"
                    />
                    <StatCard
                        label="Brands covered"
                        value={stats.brands_covered}
                        icon={Tags}
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead>Visit days</TableHead>
                        <TableHead>Brands</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {bookers.data.length === 0 && (
                        <EmptyRow colSpan={6}>No bookers found.</EmptyRow>
                    )}
                    {bookers.data.map((booker) => (
                        <TableRow key={booker.id}>
                            <TableCell>
                                <div className="font-medium">{booker.name}</div>
                                {booker.company && (
                                    <div className="text-xs text-muted-foreground">
                                        {booker.company}
                                    </div>
                                )}
                            </TableCell>
                            <TableCell>{booker.phone ?? '—'}</TableCell>
                            <TableCell>
                                <div className="flex flex-wrap gap-1">
                                    {booker.visit_days.map((day, i) => (
                                        <Badge
                                            key={day}
                                            variant={
                                                day === today
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {booker.visit_day_names[i]?.slice(
                                                0,
                                                3,
                                            )}
                                        </Badge>
                                    ))}
                                </div>
                            </TableCell>
                            <TableCell className="whitespace-normal">
                                {booker.brands
                                    ?.map((b) => b.name)
                                    .join(', ') || (
                                    <span className="text-muted-foreground">
                                        —
                                    </span>
                                )}
                            </TableCell>
                            <TableCell>
                                <StatusBadge active={booker.is_active} />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={booker.name}
                                    editHref={
                                        can('catalog.manage')
                                            ? BookerController.edit(booker.id)
                                            : undefined
                                    }
                                    deleteUrl={BookerController.destroy.url(
                                        booker.id,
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
