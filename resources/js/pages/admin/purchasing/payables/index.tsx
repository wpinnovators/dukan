import { Link } from '@inertiajs/react';
import { Banknote, Receipt, Tags, Wallet } from 'lucide-react';
import PayableController from '@/actions/App/Http/Controllers/Admin/PayableController';
import EmptyRow from '@/components/admin/empty-row';
import IndexPage from '@/components/admin/index-page';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/payables';

type BrandBalance = { id: number; name: string; balance: number };

type Stats = {
    total_outstanding: number;
    brands_owed: number;
    billed_this_month: number;
    paid_this_month: number;
};

export default function PayablesIndex({
    brands,
    total,
    stats,
}: {
    brands: BrandBalance[];
    total: number;
    stats: Stats;
}) {
    return (
        <IndexPage
            title="Payables"
            description="What the shop owes each brand: delivery bills minus payments."
            breadcrumbs={[{ title: 'Payables', href: index() }]}
            footer={
                <span className="text-sm text-muted-foreground">
                    {brands.length} brands with bills
                </span>
            }
            stats={
                <StatGrid>
                    <StatCard
                        label="Total owed"
                        value={formatPkr(stats.total_outstanding)}
                        icon={Wallet}
                        tone={
                            stats.total_outstanding > 0 ? 'warning' : 'success'
                        }
                    />
                    <StatCard
                        label="Brands owed"
                        value={stats.brands_owed}
                        icon={Tags}
                    />
                    <StatCard
                        label="Billed this month"
                        value={formatPkr(stats.billed_this_month)}
                        icon={Receipt}
                    />
                    <StatCard
                        label="Paid this month"
                        value={formatPkr(stats.paid_this_month)}
                        icon={Banknote}
                        tone="success"
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Brand</TableHead>
                        <TableHead className="text-right">Owed</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {brands.length === 0 && (
                        <EmptyRow colSpan={2}>
                            No bills yet. Receiving a delivery adds a bill.
                        </EmptyRow>
                    )}
                    {brands.map((brand) => (
                        <TableRow key={brand.id}>
                            <TableCell>
                                <Link
                                    href={PayableController.show(brand.id)}
                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    {brand.name}
                                </Link>
                            </TableCell>
                            <TableCell
                                className={`text-right tabular-nums ${brand.balance > 0 ? 'font-medium' : 'text-muted-foreground'}`}
                            >
                                {formatPkr(brand.balance)}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
                {brands.length > 0 && (
                    <TableFooter>
                        <TableRow>
                            <TableCell>Total outstanding</TableCell>
                            <TableCell className="text-right tabular-nums">
                                {formatPkr(total)}
                            </TableCell>
                        </TableRow>
                    </TableFooter>
                )}
            </Table>
        </IndexPage>
    );
}
