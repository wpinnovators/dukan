import { Form, Head, Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import FormField from '@/components/admin/form-field';
import OptionSelect from '@/components/admin/option-select';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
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
import { index } from '@/routes/admin/khata';
import type { KhataAccount, KhataEntry, Option, Paginated } from '@/types';

function EntryForm({
    account,
    type,
    methods,
}: {
    account: KhataAccount;
    type: 'credit' | 'payment';
    methods: Option[];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    {type === 'credit'
                        ? 'Add credit (udhaar)'
                        : 'Receive payment'}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    {...KhataController.storeEntry.form(account.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <input type="hidden" name="type" value={type} />
                            <FormField
                                label="Amount (Rs)"
                                htmlFor={`${type}-amount`}
                                error={errors.amount}
                            >
                                <Input
                                    id={`${type}-amount`}
                                    name="amount"
                                    type="number"
                                    min={1}
                                    step="1"
                                    required
                                />
                            </FormField>
                            {type === 'payment' && (
                                <FormField
                                    label="Method"
                                    error={errors.payment_method}
                                >
                                    <OptionSelect
                                        name="payment_method"
                                        options={methods}
                                        defaultValue="cash"
                                    />
                                </FormField>
                            )}
                            <FormField
                                label={
                                    type === 'credit' ? 'Items / note' : 'Note'
                                }
                                htmlFor={`${type}-note`}
                                error={errors.note}
                            >
                                <Input
                                    id={`${type}-note`}
                                    name="note"
                                    placeholder={
                                        type === 'credit'
                                            ? 'e.g. 5kg flour, 1L oil'
                                            : ''
                                    }
                                />
                            </FormField>
                            <Button
                                disabled={processing}
                                variant={
                                    type === 'credit' ? 'default' : 'secondary'
                                }
                                className="w-full"
                            >
                                {type === 'credit'
                                    ? 'Add credit'
                                    : 'Save payment'}
                            </Button>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

export default function KhataShow({
    account,
    entries,
    methods,
}: {
    account: KhataAccount;
    entries: Paginated<KhataEntry>;
    methods: Option[];
}) {
    const can = useCan();

    function removeEntry(entry: KhataEntry) {
        if (
            confirm(`Remove this ${entry.type} of ${formatPkr(entry.amount)}?`)
        ) {
            router.delete(KhataController.destroyEntry.url(entry.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title={account.full_name} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-2">
                        <Heading
                            title={account.full_name}
                            description={[
                                account.phone,
                                account.address,
                                `pays on day ${account.payment_day} (next ${account.next_due_date})`,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        />
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="text-2xl font-semibold">
                                {formatPkr(account.balance)}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                owed
                                {Number(account.monthly_limit) > 0 &&
                                    ` of ${formatPkr(account.monthly_limit)} limit`}
                            </span>
                            {account.is_overdue && (
                                <Badge variant="destructive">Overdue</Badge>
                            )}
                            {account.is_over_limit && (
                                <Badge variant="secondary">Over limit</Badge>
                            )}
                        </div>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={KhataController.edit(account.id)}>
                            <Pencil /> Edit
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 lg:grid-cols-[1fr_20rem]">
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
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {entries.data.length === 0 && (
                                    <TableRow>
                                        <TableCell
                                            colSpan={6}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No entries yet.
                                        </TableCell>
                                    </TableRow>
                                )}
                                {entries.data.map((entry) => (
                                    <TableRow key={entry.id}>
                                        <TableCell>
                                            {entry.entry_date}
                                        </TableCell>
                                        <TableCell>
                                            {entry.type_label}
                                        </TableCell>
                                        <TableCell className="whitespace-normal">
                                            {entry.note ?? ''}
                                        </TableCell>
                                        <TableCell>
                                            {entry.user?.name ?? '—'}
                                        </TableCell>
                                        <TableCell
                                            className={`text-right font-medium ${entry.signed_amount < 0 ? 'text-green-600' : ''}`}
                                        >
                                            {entry.signed_amount < 0
                                                ? '−'
                                                : '+'}
                                            {formatPkr(
                                                Math.abs(entry.signed_amount),
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {can('records.delete') && (
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Remove entry"
                                                    onClick={() =>
                                                        removeEntry(entry)
                                                    }
                                                >
                                                    <Trash2 className="text-destructive" />
                                                </Button>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <Pagination paginator={entries} />
                    </div>
                    <div className="space-y-4">
                        <EntryForm
                            account={account}
                            type="credit"
                            methods={methods}
                        />
                        <EntryForm
                            account={account}
                            type="payment"
                            methods={methods}
                        />
                    </div>
                </div>
            </div>
        </>
    );
}

KhataShow.layout = {
    breadcrumbs: [{ title: 'Khata', href: index() }],
};
