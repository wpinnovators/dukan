import { Form, Head } from '@inertiajs/react';
import PayableController from '@/actions/App/Http/Controllers/Admin/PayableController';
import FormField from '@/components/admin/form-field';
import OptionSelect from '@/components/admin/option-select';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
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
    return (
        <>
            <Head title={`${brand.name} payable`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={brand.name}
                    description={`Currently owed: ${formatPkr(balance)}`}
                />
                <div className="grid gap-4 lg:grid-cols-[1fr_22rem]">
                    <div className="space-y-4">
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
                                {entries.data.map((entry) => (
                                    <TableRow key={entry.id}>
                                        <TableCell>
                                            {entry.entry_date}
                                        </TableCell>
                                        <TableCell>
                                            {entry.type_label}
                                            {entry.method && (
                                                <span className="ml-1 text-xs text-muted-foreground">
                                                    ({entry.method})
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="whitespace-normal">
                                            {entry.note ?? ''}
                                        </TableCell>
                                        <TableCell>
                                            {entry.user?.name ?? '—'}
                                        </TableCell>
                                        <TableCell
                                            className={`text-right ${entry.signed_amount < 0 ? 'text-green-600' : ''}`}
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
                        <Pagination paginator={entries} />
                    </div>

                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle>Record payment</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...PayableController.store.form(brand.id)}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="space-y-4"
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
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

PayableShow.layout = {
    breadcrumbs: [{ title: 'Payables', href: index() }],
};
