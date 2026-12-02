import { Form, Link, router } from '@inertiajs/react';
import {
    Banknote,
    PiggyBank,
    ShoppingBasket,
    Trash2,
    User,
    Wallet,
} from 'lucide-react';
import HomeExpenseController from '@/actions/App/Http/Controllers/Admin/HomeExpenseController';
import { Panel } from '@/components/admin/detail-page';
import EmptyRow from '@/components/admin/empty-row';
import FormField from '@/components/admin/form-field';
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
import { index } from '@/routes/admin/home';
import type { HomeExpense, HomeReport } from '@/types';

function describe(expense: HomeExpense): string {
    if (expense.type === 'cash') {
        return expense.note ?? 'Cash';
    }

    return (expense.items ?? [])
        .map((item) => `${item.product_name} × ${item.quantity_pieces}`)
        .join(', ');
}

function CashWithdrawal({ people }: { people: string[] }) {
    return (
        <Panel title="Cash withdrawal">
            <Form
                {...HomeExpenseController.storeCash.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="space-y-4 p-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid grid-cols-2 items-start gap-4">
                            <FormField
                                label="For"
                                htmlFor="cash-requested_by"
                                error={errors.requested_by}
                            >
                                <Input
                                    id="cash-requested_by"
                                    name="requested_by"
                                    list="home-people"
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Amount (Rs)"
                                htmlFor="cash-amount"
                                error={errors.amount}
                            >
                                <Input
                                    id="cash-amount"
                                    name="amount"
                                    type="number"
                                    min={1}
                                    required
                                />
                            </FormField>
                        </div>
                        <datalist id="home-people">
                            {people.map((person) => (
                                <option key={person} value={person} />
                            ))}
                        </datalist>
                        <FormField
                            label="What for"
                            htmlFor="cash-note"
                            error={errors.note}
                        >
                            <Input
                                id="cash-note"
                                name="note"
                                placeholder="e.g. vegetables, medicine"
                            />
                        </FormField>
                        <Button disabled={processing} className="w-full">
                            Record withdrawal
                        </Button>
                    </>
                )}
            </Form>
        </Panel>
    );
}

export default function HomeIndex({
    month,
    expenses,
    report,
    people,
}: {
    month: string;
    expenses: HomeExpense[];
    report: HomeReport | null;
    people: string[];
}) {
    const can = useCan();
    const monthTotal = expenses.reduce(
        (sum, expense) => sum + Number(expense.total),
        0,
    );

    function remove(expense: HomeExpense) {
        if (
            confirm(
                `Remove this ${expense.type} entry of ${formatPkr(expense.total)}?${expense.type === 'items' ? ' Items go back into stock.' : ''}`,
            )
        ) {
            router.delete(HomeExpenseController.destroy.url(expense.id), {
                preserveScroll: true,
            });
        }
    }

    const showSide = report || can('home.withdraw_cash');

    return (
        <IndexPage
            title="Home expenses"
            description="Items and cash taken from the shop for home, counted against the monthly allowance."
            breadcrumbs={[{ title: 'Home expenses', href: index() }]}
            createHref={HomeExpenseController.create()}
            createLabel="Items taken home"
            footer={
                <span className="text-sm text-muted-foreground">
                    {expenses.length} entries · {formatPkr(monthTotal)} this
                    month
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
                report ? (
                    <StatGrid>
                        <StatCard
                            label="Monthly allowance"
                            value={formatPkr(report.allowance)}
                            icon={PiggyBank}
                        />
                        <StatCard
                            label="Used"
                            value={formatPkr(report.total)}
                            hint={`Items ${formatPkr(report.items_total)} · Cash ${formatPkr(report.cash_total)}`}
                            icon={Wallet}
                            tone={
                                report.is_over_allowance ? 'danger' : 'default'
                            }
                        />
                        <StatCard
                            label={
                                report.remaining < 0
                                    ? 'Over allowance by'
                                    : 'Remaining'
                            }
                            value={formatPkr(Math.abs(report.remaining))}
                            icon={Banknote}
                            tone={report.remaining < 0 ? 'danger' : 'success'}
                        />
                        <StatCard
                            label="Biggest spender"
                            value={report.by_person[0]?.requested_by ?? '—'}
                            hint={
                                report.by_person[0]
                                    ? formatPkr(report.by_person[0].total)
                                    : undefined
                            }
                            icon={User}
                        />
                    </StatGrid>
                ) : (
                    <StatGrid>
                        <StatCard
                            label="Entries this month"
                            value={expenses.length}
                            icon={ShoppingBasket}
                        />
                        <StatCard
                            label="Total this month"
                            value={formatPkr(monthTotal)}
                            icon={Wallet}
                        />
                    </StatGrid>
                )
            }
            before={
                showSide && (
                    <div className="grid items-start gap-4 lg:grid-cols-[1fr_22rem]">
                        {report ? (
                            <Panel title="Week by week">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Week</TableHead>
                                            <TableHead className="text-right">
                                                Items
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Cash
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Total
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {report.weeks.map((week) => (
                                            <TableRow key={week.from}>
                                                <TableCell>
                                                    {week.from} → {week.to}
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">
                                                    {formatPkr(
                                                        week.items_total,
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">
                                                    {formatPkr(week.cash_total)}
                                                </TableCell>
                                                <TableCell className="text-right font-medium tabular-nums">
                                                    {formatPkr(week.total)}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                    <TableFooter>
                                        <TableRow>
                                            <TableCell>Month</TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatPkr(report.items_total)}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatPkr(report.cash_total)}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatPkr(report.total)}
                                            </TableCell>
                                        </TableRow>
                                    </TableFooter>
                                </Table>
                            </Panel>
                        ) : (
                            <div />
                        )}
                        {can('home.withdraw_cash') && (
                            <CashWithdrawal people={people} />
                        )}
                    </div>
                )
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Date</TableHead>
                        <TableHead>For</TableHead>
                        <TableHead>Type</TableHead>
                        <TableHead>Details</TableHead>
                        <TableHead className="text-right">Amount</TableHead>
                        {can('records.delete') && (
                            <TableHead className="w-12" />
                        )}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {expenses.length === 0 && (
                        <EmptyRow colSpan={can('records.delete') ? 6 : 5}>
                            Nothing taken home this month.{' '}
                            <Link
                                href={HomeExpenseController.create()}
                                className="underline"
                            >
                                Record items
                            </Link>
                        </EmptyRow>
                    )}
                    {expenses.map((expense) => (
                        <TableRow key={expense.id}>
                            <TableCell>{expense.expense_date}</TableCell>
                            <TableCell className="font-medium">
                                {expense.requested_by}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    variant={
                                        expense.type === 'cash'
                                            ? 'secondary'
                                            : 'outline'
                                    }
                                >
                                    {expense.type_label}
                                </Badge>
                            </TableCell>
                            <TableCell className="max-w-md whitespace-normal text-muted-foreground">
                                {describe(expense)}
                            </TableCell>
                            <TableCell className="text-right font-medium tabular-nums">
                                {formatPkr(expense.total)}
                            </TableCell>
                            {can('records.delete') && (
                                <TableCell className="text-right">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Remove entry"
                                        onClick={() => remove(expense)}
                                    >
                                        <Trash2 className="text-destructive" />
                                    </Button>
                                </TableCell>
                            )}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
