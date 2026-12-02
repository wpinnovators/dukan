import { Form } from '@inertiajs/react';
import PayableController from '@/actions/App/Http/Controllers/Admin/PayableController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import EmptyRow from '@/components/admin/empty-row';
import FormField from '@/components/admin/form-field';
import OptionSelect from '@/components/admin/option-select';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import Pagination from '@/components/pagination';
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
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/payables';
import type { LedgerEntry, Option, Paginated } from '@/types';

export default function PayableShow({
    brand,
    balance,
    entries,
    methods,
}: {
    brand: { id: number; name: string };
    balance: number;
    entries: Paginated<LedgerEntry>;
    methods: Option[];
}) {
    const billed = entries.data
        .filter((e) => e.type === 'bill')
        .reduce((sum, e) => sum + Number(e.amount), 0);
    const paid = entries.data
        .filter((e) => e.type === 'payment')
        .reduce((sum, e) => sum + Number(e.amount), 0);

    return (
        <DetailPage
            title={brand.name}
            description="Bills from deliveries, payments and adjustments."
            breadcrumbs={[
                { title: 'Payables', href: index() },
                { title: brand.name, href: PayableController.show(brand.id) },
            ]}
        >
            <StatGrid>
                <StatCard
                    label="Currently owed"
                    value={formatPkr(balance)}
                    tone={balance > 0 ? 'warning' : 'success'}
                />
                <StatCard
                    label="Billed (this page)"
                    value={formatPkr(billed)}
                />
                <StatCard
                    label="Paid (this page)"
                    value={formatPkr(paid)}
                    tone="success"
                />
                <StatCard label="Entries" value={entries.total} />
            </StatGrid>

            <div className="grid items-start gap-6 lg:grid-cols-[1fr_22rem]">
                <Panel title="Ledger">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Date</TableHead>
                                <TableHead>Type</TableHead>
                                <TableHead>Note</TableHead>
                                <TableHead>By</TableHead>
                                <TableHead className="text-right">
                                    Amount
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.data.length === 0 && (
                                <EmptyRow colSpan={5}>No entries yet.</EmptyRow>
                            )}
                            {entries.data.map((entry) => (
                                <TableRow key={entry.id}>
                                    <TableCell>{entry.entry_date}</TableCell>
                                    <TableCell>
                                        {entry.type_label}
                                        {entry.method && (
                                            <span className="ml-1 text-xs text-muted-foreground">
                                                ({entry.method})
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell className="whitespace-normal text-muted-foreground">
                                        {entry.note ?? ''}
                                    </TableCell>
                                    <TableCell>
                                        {entry.user?.name ?? '—'}
                                    </TableCell>
                                    <TableCell
                                        className={`text-right tabular-nums ${entry.signed_amount < 0 ? 'text-green-600' : ''}`}
                                    >
                                        {entry.signed_amount < 0 ? '−' : ''}
                                        {formatPkr(
                                            Math.abs(entry.signed_amount),
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <div className="border-t px-4 py-3">
                        <Pagination paginator={entries} />
                    </div>
                </Panel>

                <Panel title="Record payment">
                    <Form
                        {...PayableController.store.form(brand.id)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-4 p-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="type"
                                    value="payment"
                                />
                                <FormField
                                    label="Amount (Rs)"
                                    htmlFor="amount"
                                    error={errors.amount}
                                >
                                    <Input
                                        id="amount"
                                        name="amount"
                                        type="number"
                                        step="0.01"
                                        min={0.01}
                                        required
                                    />
                                </FormField>
                                <div className="grid grid-cols-2 items-start gap-4">
                                    <FormField
                                        label="Method"
                                        htmlFor="method"
                                        error={errors.method}
                                    >
                                        <OptionSelect
                                            name="method"
                                            options={methods}
                                            defaultValue="cash"
                                        />
                                    </FormField>
                                    <FormField
                                        label="Date"
                                        htmlFor="entry_date"
                                        error={errors.entry_date}
                                    >
                                        <Input
                                            id="entry_date"
                                            name="entry_date"
                                            type="date"
                                            defaultValue={new Date()
                                                .toISOString()
                                                .slice(0, 10)}
                                        />
                                    </FormField>
                                </div>
                                <FormField
                                    label="Note"
                                    htmlFor="note"
                                    error={errors.note}
                                >
                                    <Input id="note" name="note" />
                                </FormField>
                                <Button
                                    disabled={processing}
                                    className="w-full"
                                >
                                    Save payment
                                </Button>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </DetailPage>
    );
}
