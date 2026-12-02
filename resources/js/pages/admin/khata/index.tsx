import { Link } from '@inertiajs/react';
import { AlarmClock, AlertOctagon, BookUser, Wallet } from 'lucide-react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import { Panel } from '@/components/admin/detail-page';
import EmptyRow from '@/components/admin/empty-row';
import EntityAvatar from '@/components/admin/entity-avatar';
import IndexPage from '@/components/admin/index-page';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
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

type Stats = {
    total_outstanding: number;
    accounts: number;
    over_limit: number;
    due_soon: number;
    overdue: number;
};

function DueList({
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
        <Panel
            title={title}
            actions={
                <Badge
                    variant={
                        tone === 'danger' && accounts.length > 0
                            ? 'destructive'
                            : 'secondary'
                    }
                >
                    {accounts.length}
                </Badge>
            }
        >
            {accounts.length === 0 ? (
                <p className="p-6 text-center text-sm text-muted-foreground">
                    {empty}
                </p>
            ) : (
                <ul className="divide-y text-sm">
                    {accounts.map((account) => (
                        <li
                            key={account.id}
                            className="flex items-center justify-between gap-4 px-4 py-2.5"
                        >
                            <Link
                                href={KhataController.show(account.id)}
                                className="flex min-w-0 items-center gap-2 truncate font-medium underline-offset-4 hover:underline"
                            >
                                <EntityAvatar
                                    src={account.avatar_url}
                                    name={account.full_name}
                                    size="sm"
                                />
                                {account.full_name}
                                <span className="ml-2 font-normal text-muted-foreground">
                                    {account.phone}
                                </span>
                            </Link>
                            <span className="shrink-0 text-right">
                                <span className="font-medium tabular-nums">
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
        </Panel>
    );
}

export default function KhataIndex({
    accounts,
    filters,
    dueSoon,
    overdue,
    stats,
}: {
    accounts: Paginated<KhataAccount>;
    filters: { search: string };
    dueSoon: KhataAccount[];
    overdue: KhataAccount[];
    stats: Stats;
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
            stats={
                <StatGrid>
                    <StatCard
                        label="Total outstanding"
                        value={formatPkr(stats.total_outstanding)}
                        icon={Wallet}
                        hint={`${stats.accounts} active accounts`}
                    />
                    <StatCard
                        label="Overdue"
                        value={stats.overdue}
                        icon={AlertOctagon}
                        tone={stats.overdue > 0 ? 'danger' : 'default'}
                    />
                    <StatCard
                        label="Due this week"
                        value={stats.due_soon}
                        icon={AlarmClock}
                        tone={stats.due_soon > 0 ? 'warning' : 'default'}
                    />
                    <StatCard
                        label="Over limit"
                        value={stats.over_limit}
                        icon={BookUser}
                        tone={stats.over_limit > 0 ? 'warning' : 'default'}
                    />
                </StatGrid>
            }
            before={
                (overdue.length > 0 || dueSoon.length > 0) && (
                    <div className="grid items-start gap-4 lg:grid-cols-2">
                        <DueList
                            title="Overdue"
                            accounts={overdue}
                            empty="No one has missed their payment date."
                            tone="danger"
                        />
                        <DueList
                            title="Due in the next 7 days"
                            accounts={dueSoon}
                            empty="No payments due this week."
                            tone="warning"
                        />
                    </div>
                )
            }
        >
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
                        <EmptyRow colSpan={6}>
                            No khata accounts found.
                        </EmptyRow>
                    )}
                    {accounts.data.map((account) => (
                        <TableRow key={account.id}>
                            <TableCell>
                                <Link
                                    href={KhataController.show(account.id)}
                                    className="flex items-center gap-3 font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    <EntityAvatar
                                        src={account.avatar_url}
                                        name={account.full_name}
                                        size="md"
                                    />
                                    {account.full_name}
                                </Link>
                            </TableCell>
                            <TableCell>{account.phone}</TableCell>
                            <TableCell className="text-right font-medium tabular-nums">
                                {formatPkr(account.balance)}
                            </TableCell>
                            <TableCell className="text-right tabular-nums">
                                {Number(account.monthly_limit) > 0
                                    ? formatPkr(account.monthly_limit)
                                    : 'No limit'}
                            </TableCell>
                            <TableCell>Day {account.payment_day}</TableCell>
                            <TableCell>
                                <div className="flex flex-wrap gap-1">
                                    {!account.is_active && (
                                        <Badge variant="outline">
                                            Inactive
                                        </Badge>
                                    )}
                                    {account.is_overdue && (
                                        <Badge variant="destructive">
                                            Overdue
                                        </Badge>
                                    )}
                                    {account.is_over_limit && (
                                        <Badge variant="secondary">
                                            Over limit
                                        </Badge>
                                    )}
                                    {account.is_active &&
                                        !account.is_overdue &&
                                        !account.is_over_limit && (
                                            <Badge variant="outline">OK</Badge>
                                        )}
                                </div>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
