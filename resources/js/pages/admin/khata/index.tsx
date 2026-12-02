import { Link } from '@inertiajs/react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import IndexPage from '@/components/admin/index-page';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/khata';
import type { KhataAccount, Paginated } from '@/types';

function DueCard({
    title,
    accounts,
    empty,
    tone,
}: {
    title: string;
    accounts: KhataAccount[];
    empty: string;
    tone: 'warning' | 'danger';
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle
                    className={
                        tone === 'danger'
                            ? 'text-destructive'
                            : 'text-amber-600'
                    }
                >
                    {title} ({accounts.length})
                </CardTitle>
            </CardHeader>
            <CardContent>
                {accounts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{empty}</p>
                ) : (
                    <ul className="divide-y text-sm">
                        {accounts.map((account) => (
                            <li
                                key={account.id}
                                className="flex items-center justify-between py-2"
                            >
                                <Link
                                    href={KhataController.show(account.id)}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {account.full_name}
                                    <span className="ml-2 text-xs text-muted-foreground">
                                        {account.phone}
                                    </span>
                                </Link>
                                <span className="text-right">
                                    <span className="font-medium">
                                        {formatPkr(account.balance)}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {tone === 'danger'
                                            ? `was due on day ${account.payment_day}`
                                            : `due ${account.next_due_date}`}
                                    </span>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export default function KhataIndex({
    accounts,
    filters,
    dueSoon,
    overdue,
}: {
    accounts: Paginated<KhataAccount>;
    filters: { search: string };
    dueSoon: KhataAccount[];
    overdue: KhataAccount[];
}) {
    return (
        <IndexPage
            title="Khata"
            description="Post-paid customers who settle their balance on a fixed day each month."
            createHref={KhataController.create()}
            createLabel="Open khata"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name or phone…"
            paginator={accounts}
        >
            <div className="grid gap-4 md:grid-cols-2">
                <DueCard
                    title="Overdue"
                    accounts={overdue}
                    empty="No one has missed their payment date."
                    tone="danger"
                />
                <DueCard
                    title="Due in the next 7 days"
                    accounts={dueSoon}
                    empty="No payments due this week."
                    tone="warning"
                />
            </div>
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Customer</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead className="text-right">Owes</TableHead>
                        <TableHead className="text-right">Limit</TableHead>
                        <TableHead>Pays on</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {accounts.data.length === 0 && (
                        <TableRow>
                            <TableCell
                                colSpan={6}
                                className="py-8 text-center text-muted-foreground"
                            >
                                No khata accounts yet.
                            </TableCell>
                        </TableRow>
                    )}
                    {accounts.data.map((account) => (
                        <TableRow key={account.id}>
                            <TableCell>
                                <Link
                                    href={KhataController.show(account.id)}
                                    className="font-medium underline-offset-4 hover:underline"
                                >
                                    {account.full_name}
                                </Link>
                            </TableCell>
                            <TableCell>{account.phone}</TableCell>
                            <TableCell className="text-right font-medium">
                                {formatPkr(account.balance)}
                            </TableCell>
                            <TableCell className="text-right">
                                {Number(account.monthly_limit) > 0
                                    ? formatPkr(account.monthly_limit)
                                    : 'No limit'}
                            </TableCell>
                            <TableCell>Day {account.payment_day}</TableCell>
                            <TableCell className="space-x-1">
                                {!account.is_active && (
                                    <Badge variant="outline">Inactive</Badge>
                                )}
                                {account.is_overdue && (
                                    <Badge variant="destructive">Overdue</Badge>
                                )}
                                {account.is_over_limit && (
                                    <Badge variant="secondary">
                                        Over limit
                                    </Badge>
                                )}
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}

KhataIndex.layout = {
    breadcrumbs: [{ title: 'Khata', href: index() }],
};
