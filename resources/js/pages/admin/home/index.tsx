import { Form, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import HomeExpenseController from '@/actions/App/Http/Controllers/Admin/HomeExpenseController';
import FormField from '@/components/admin/form-field';
import IndexPage from '@/components/admin/index-page';
import StatCard from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

function CashWithdrawalCard({ people }: { people: string[] }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Cash withdrawal</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    {...HomeExpenseController.storeCash.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-3"
                >
                    {({ processing, errors }) => (
                        <>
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
                            <datalist id="home-people">
                                {people.map((person) => (
                                    <option key={person} value={person} />
                                ))}
                            </datalist>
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
            </CardContent>
        </Card>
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

    return (
        <IndexPage
            title="Home expenses"
            description="Items and cash taken from the shop for home, counted against the monthly allowance."
            createHref={HomeExpenseController.create()}
            createLabel="Items taken home"
        >
            <label className="grid w-fit gap-1 text-sm">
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

            {report && (
                <>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard
                            label="Allowance"
                            value={formatPkr(report.allowance)}
                        />
                        <StatCard
                            label="Used"
                            value={formatPkr(report.total)}
                            hint={`Items ${formatPkr(report.items_total)} · Cash ${formatPkr(report.cash_total)}`}
                        />
                        <StatCard
                            label={
                                report.remaining < 0 ? 'Over by' : 'Remaining'
                            }
                            value={formatPkr(Math.abs(report.remaining))}
                        />
                        <StatCard
                            label="Biggest spender"
                            value={report.by_person[0]?.requested_by ?? '—'}
                            hint={
                                report.by_person[0]
                                    ? formatPkr(report.by_person[0].total)
                                    : undefined
                            }
                        />
                    </div>
                    <Card>
                        <CardHeader>
                            <CardTitle>Week by week</CardTitle>
                        </CardHeader>
                        <CardContent>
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
                                            <TableCell className="text-right">
                                                {formatPkr(week.items_total)}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {formatPkr(week.cash_total)}
                                            </TableCell>
                                            <TableCell className="text-right font-medium">
                                                {formatPkr(week.total)}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </>
            )}

            <div className="grid gap-4 lg:grid-cols-[1fr_20rem]">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Date</TableHead>
                            <TableHead>For</TableHead>
                            <TableHead>Type</TableHead>
                            <TableHead>Details</TableHead>
                            <TableHead className="text-right">Amount</TableHead>
                            <TableHead />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {expenses.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    Nothing taken home this month.
                                </TableCell>
                            </TableRow>
                        )}
                        {expenses.map((expense) => (
                            <TableRow key={expense.id}>
                                <TableCell>{expense.expense_date}</TableCell>
                                <TableCell>{expense.requested_by}</TableCell>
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
                                <TableCell className="max-w-md text-sm whitespace-normal">
                                    {describe(expense)}
                                </TableCell>
                                <TableCell className="text-right font-medium">
                                    {formatPkr(expense.total)}
                                </TableCell>
                                <TableCell className="text-right">
                                    {can('records.delete') && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Remove entry"
                                            onClick={() => remove(expense)}
                                        >
                                            <Trash2 className="text-destructive" />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                {can('home.withdraw_cash') && (
                    <CashWithdrawalCard people={people} />
                )}
            </div>
        </IndexPage>
    );
}

HomeIndex.layout = {
    breadcrumbs: [{ title: 'Home expenses', href: index() }],
};
