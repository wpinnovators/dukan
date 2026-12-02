import { Head, Link } from '@inertiajs/react';
import { Package } from 'lucide-react';
import EntityAvatar, { EntityCell } from '@/components/admin/entity-avatar';
import StatCard from '@/components/admin/stat-card';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { formatPkr, formatStock } from '@/lib/format';
import { dashboard } from '@/routes';
import { create as cashCreate } from '@/routes/admin/cash';
import { index as inventoryIndex } from '@/routes/admin/inventory';
import { index as khataIndex } from '@/routes/admin/khata';
import { reorder } from '@/routes/admin/reports';

type Summary = {
    date: string;
    weekday: string;
    boxes_opened_today: number;
    cash_counted_today: boolean;
    low_stock: {
        count: number;
        items: {
            id: number;
            name: string;
            image_url: string | null;
            stock_units: number;
            loose_pieces: number;
            unit: string | null;
            reorder_level_units: number;
        }[];
    };
    bookers_today: {
        id: number;
        name: string;
        phone: string | null;
        avatar_url: string | null;
        brands: string[];
    }[];
    khata: {
        total_outstanding: number;
        accounts: number;
        due_soon_count: number;
        overdue_count: number;
    } | null;
    sales: { today: number | null; month_to_date: number } | null;
    home_allowance: {
        allowance: number;
        total: number;
        remaining: number;
        is_over_allowance: boolean;
    } | null;
};

export default function Dashboard({ summary }: { summary: Summary }) {
    const can = useCan();
    useBreadcrumbs([]);

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {summary.weekday}, {summary.date}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Today at the shop
                        </p>
                    </div>
                    {!summary.cash_counted_today && can('cash.submit') && (
                        <Button asChild>
                            <Link href={cashCreate()}>Count today's cash</Link>
                        </Button>
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {summary.sales && (
                        <StatCard
                            label="Sales this month"
                            value={formatPkr(summary.sales.month_to_date)}
                            hint={
                                summary.sales.today !== null
                                    ? `Today ${formatPkr(summary.sales.today)}`
                                    : 'Today not counted yet'
                            }
                        />
                    )}
                    <StatCard
                        label="Boxes opened today"
                        value={String(summary.boxes_opened_today)}
                    />
                    <StatCard
                        label="Low stock"
                        value={String(summary.low_stock.count)}
                        hint="Products at or below reorder level"
                    />
                    {summary.khata && (
                        <StatCard
                            label="Khata outstanding"
                            value={formatPkr(summary.khata.total_outstanding)}
                            hint={`${summary.khata.overdue_count} overdue · ${summary.khata.due_soon_count} due this week`}
                        />
                    )}
                    {summary.home_allowance && (
                        <StatCard
                            label="Home allowance left"
                            value={formatPkr(summary.home_allowance.remaining)}
                            hint={`${formatPkr(summary.home_allowance.total)} of ${formatPkr(summary.home_allowance.allowance)} used`}
                        />
                    )}
                </div>

                <div className="grid gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Bookers visiting today</CardTitle>
                            {summary.bookers_today.length > 0 && (
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={reorder()}>What to order</Link>
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent>
                            {summary.bookers_today.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No booker visits today.
                                </p>
                            ) : (
                                <ul className="divide-y text-sm">
                                    {summary.bookers_today.map((booker) => (
                                        <li key={booker.id} className="py-2">
                                            <EntityCell
                                                src={booker.avatar_url}
                                                name={booker.name}
                                                secondary={[
                                                    booker.phone,
                                                    booker.brands.join(', '),
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Running low</CardTitle>
                            <Button size="sm" variant="outline" asChild>
                                <Link
                                    href={inventoryIndex({
                                        query: { low_stock: 1 },
                                    })}
                                >
                                    View all
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            {summary.low_stock.items.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Stock levels look good.
                                </p>
                            ) : (
                                <ul className="divide-y text-sm">
                                    {summary.low_stock.items.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex items-center justify-between gap-3 py-2"
                                        >
                                            <span className="flex items-center gap-2">
                                                <EntityAvatar
                                                    src={item.image_url}
                                                    name={item.name}
                                                    icon={Package}
                                                    shape="square"
                                                    size="sm"
                                                />
                                                {item.name}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {formatStock(
                                                    item.stock_units,
                                                    item.loose_pieces,
                                                    item.unit ?? undefined,
                                                )}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {summary.khata && summary.khata.overdue_count > 0 && (
                    <p className="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm">
                        {summary.khata.overdue_count} khata customer
                        {summary.khata.overdue_count === 1
                            ? ' has'
                            : 's have'}{' '}
                        missed their payment date.{' '}
                        <Link
                            href={khataIndex()}
                            className="font-medium underline underline-offset-4"
                        >
                            See who
                        </Link>
                    </p>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
