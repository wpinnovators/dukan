import { Link, router } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import CashClosingController from '@/actions/App/Http/Controllers/Admin/CashClosingController';
import IndexPage from '@/components/admin/index-page';
import StatCard from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/cash';
import type { CashClosing, CashSummary } from '@/types';

export default function CashIndex({
    month,
    closings,
    summary,
}: {
    month: string;
    closings: CashClosing[];
    summary: CashSummary | null;
}) {
    const can = useCan();

    function finalize(closing: CashClosing) {
        if (
            confirm(
                `Finalize ${closing.closing_date}? Salesmen will no longer be able to change it.`,
            )
        ) {
            router.post(
                CashClosingController.finalize.url(closing.id),
                {},
                { preserveScroll: true },
            );
        }
    }

    return (
        <IndexPage
            title="Daily cash"
            description="End-of-day note count. Sales = cash counted − change kept from yesterday − khata cash received."
            createHref={CashClosingController.create()}
            createLabel="Count today's cash"
        >
            <div className="flex flex-wrap items-end gap-4">
                <label className="grid gap-1 text-sm">
                    Month
                    <Input
                        type="month"
                        value={month}
                        onChange={(event) =>
                            router.get(
                                index.url(),
                                { month: event.target.value },
                                { preserveState: true },
                            )
                        }
                    />
                </label>
            </div>

            {summary && (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Sales this month"
                        value={formatPkr(summary.total_sales)}
                        hint={`${summary.days} days counted`}
                    />
                    <StatCard
                        label="Average per day"
                        value={formatPkr(summary.average_daily_sales)}
                    />
                    <StatCard
                        label="Taken home"
                        value={formatPkr(summary.total_taken_home)}
                    />
                    <StatCard
                        label="Total savings"
                        value={formatPkr(summary.savings_to_date)}
                        hint="Opening savings + all cash taken home"
                    />
                </div>
            )}

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Date</TableHead>
                        <TableHead className="text-right">Counted</TableHead>
                        <TableHead className="text-right">
                            From yesterday
                        </TableHead>
                        <TableHead className="text-right">Khata cash</TableHead>
                        <TableHead className="text-right">Sales</TableHead>
                        <TableHead className="text-right">
                            Kept in shop
                        </TableHead>
                        <TableHead className="text-right">Taken home</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead />
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {closings.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={9}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No cash counted this month.
                            </TableCell>
                        </TableRow>
                    )}
                    {closings.map((closing) => (
                        <TableRow key={closing.id}>
                            <TableCell>
                                <Link
                                    href={CashClosingController.create({
                                        query: { date: closing.closing_date },
                                    })}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {closing.closing_date}
                                </Link>
                                <div className="text-xs text-muted-foreground">
                                    {closing.submitted_by?.name}
                                </div>
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(closing.counted_total)}
                            </TableCell>
                            <TableCell className="text-right text-muted-foreground">
                                {formatPkr(closing.opening_float)}
                            </TableCell>
                            <TableCell className="text-right text-muted-foreground">
                                {formatPkr(closing.khata_cash_received)}
                            </TableCell>
                            <TableCell className="text-right font-semibold">
                                {formatPkr(closing.gross_sales)}
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(closing.kept_in_shop)}
                            </TableCell>
                            <TableCell className="text-right">
                                {formatPkr(closing.taken_home)}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant={
                                        closing.status === 'finalized'
                                            ? 'outline'
                                            : 'secondary'
                                    }
                                >
                                    {closing.status_label}
                                </Badge>
                            </TableCell>
                            <TableCell className="text-right">
                                {closing.status === 'submitted' &&
                                    can('cash.finalize') && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => finalize(closing)}
                                        >
                                            <Lock /> Finalize
                                        </Button>
                                    )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}

CashIndex.layout = {
    breadcrumbs: [{ title: 'Daily cash', href: index() }],
};
