import { Link, router } from '@inertiajs/react';
import {
    CalendarCheck,
    Clock,
    Coins,
    Lock,
    PiggyBank,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import CashClosingController from '@/actions/App/Http/Controllers/Admin/CashClosingController';
import EmptyRow from '@/components/admin/empty-row';
import IndexPage from '@/components/admin/index-page';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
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
    const pending = closings.filter(
        (closing) => closing.status === 'submitted',
    ).length;
    const sum = (key: keyof CashClosing) =>
        closings.reduce(
            (total, closing) => total + Number(closing[key] ?? 0),
            0,
        );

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
            breadcrumbs={[{ title: 'Daily cash', href: index() }]}
            createHref={CashClosingController.create()}
            createLabel="Count today's cash"
            footer={
                <span className="text-sm text-muted-foreground">
                    {closings.length} days counted in this month
                </span>
            }
            filters={
                <label className="flex items-center gap-2 text-sm text-muted-foreground">
                    Month
                    <Input
                        type="month"
                        value={month}
                        className="w-44"
                        onChange={(event) =>
                            router.get(
                                index.url(),
                                { month: event.target.value },
                                { preserveState: true },
                            )
                        }
                    />
                </label>
            }
            stats={
                summary ? (
                    <StatGrid>
                        <StatCard
                            label="Sales this month"
                            value={formatPkr(summary.total_sales)}
                            hint={`${summary.days} days counted`}
                            icon={TrendingUp}
                            tone="success"
                        />
                        <StatCard
                            label="Average per day"
                            value={formatPkr(summary.average_daily_sales)}
                            icon={Coins}
                        />
                        <StatCard
                            label="Taken home"
                            value={formatPkr(summary.total_taken_home)}
                            icon={Wallet}
                        />
                        <StatCard
                            label="Total savings"
                            value={formatPkr(summary.savings_to_date)}
                            hint="Opening savings + all cash taken home"
                            icon={PiggyBank}
                        />
                    </StatGrid>
                ) : (
                    <StatGrid>
                        <StatCard
                            label="Days counted"
                            value={closings.length}
                            icon={CalendarCheck}
                        />
                        <StatCard
                            label="Waiting for admin check"
                            value={pending}
                            icon={Clock}
                            tone={pending > 0 ? 'warning' : 'default'}
                        />
                    </StatGrid>
                )
            }
        >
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
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {closings.length === 0 && (
                        <EmptyRow colSpan={9}>
                            No cash counted this month.
                        </EmptyRow>
                    )}
                    {closings.map((closing) => (
                        <TableRow key={closing.id}>
                            <TableCell>
                                <Link
                                    href={CashClosingController.create({
                                        query: { date: closing.closing_date },
                                    })}
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    {closing.closing_date}
                                </Link>
                                <div className="text-xs text-muted-foreground">
                                    {closing.submitted_by?.name}
                                </div>
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(closing.counted_total)}
                            </TableCell>
                            <TableCell className="text-right text-muted-foreground tabular-nums">
                                {formatPkr(closing.opening_float)}
                            </TableCell>
                            <TableCell className="text-right text-muted-foreground tabular-nums">
                                {formatPkr(closing.khata_cash_received)}
                            </TableCell>
                            <TableCell className="text-right font-semibold tabular-nums">
                                {formatPkr(closing.gross_sales)}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(closing.kept_in_shop)}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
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
                {closings.length > 0 && (
                    <TableFooter>
                        <TableRow>
                            <TableCell>Month total</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(sum('counted_total'))}
                            </TableCell>
                            <TableCell />
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(sum('khata_cash_received'))}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(sum('gross_sales'))}
                            </TableCell>
                            <TableCell />
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(sum('taken_home'))}
                            </TableCell>
                            <TableCell colSpan={2} />
                        </TableRow>
                    </TableFooter>
                )}
            </Table>
        </IndexPage>
    );
}
