import { Form, Link, router } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import DetailPage, { Panel } from '@/components/admin/detail-page';
import EmptyRow from '@/components/admin/empty-row';
import EntityAvatar from '@/components/admin/entity-avatar';
import FormField from '@/components/admin/form-field';
import OptionSelect from '@/components/admin/option-select';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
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
        <Panel
            title={
                type === 'credit' ? 'Add credit (udhaar)' : 'Receive payment'
            }
        >
            <Form
                {...KhataController.storeEntry.form(account.id)}
                options={{ preserveScroll: true }}
                resetOnSuccess
                className="space-y-4 p-4"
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
                            label={type === 'credit' ? 'Items / note' : 'Note'}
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
                            {type === 'credit' ? 'Add credit' : 'Save payment'}
                        </Button>
                    </>
                )}
            </Form>
        </Panel>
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
    const limit = Number(account.monthly_limit);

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
        <DetailPage
            title={account.full_name}
            media={
                <EntityAvatar
                    src={account.avatar_url}
                    name={account.full_name}
                    size="lg"
                />
            }
            meta={
                <>
                    {account.is_overdue && (
                        <Badge variant="destructive">Overdue</Badge>
                    )}
                    {account.is_over_limit && (
                        <Badge variant="secondary">Over limit</Badge>
                    )}
                    {!account.is_active && (
                        <Badge variant="outline">Inactive</Badge>
                    )}
                </>
            }
            description={[account.phone, account.address]
                .filter(Boolean)
                .join(' · ')}
            breadcrumbs={[
                { title: 'Khata', href: index() },
                {
                    title: account.full_name,
                    href: KhataController.show(account.id),
                },
            ]}
            actions={
                <Button variant="outline" asChild>
                    <Link href={KhataController.edit(account.id)}>
                        <Pencil /> Edit
                    </Link>
                </Button>
            }
        >
            <StatGrid>
                <StatCard
                    label="Owes"
                    value={formatPkr(account.balance)}
                    tone={
                        account.is_over_limit
                            ? 'danger'
                            : account.balance > 0
                              ? 'warning'
                              : 'success'
                    }
                />
                <StatCard
                    label="Monthly limit"
                    value={limit > 0 ? formatPkr(limit) : 'No limit'}
                    hint={
                        limit > 0
                            ? `${Math.round((account.balance / limit) * 100)}% used`
                            : undefined
                    }
                />
                <StatCard
                    label="Next payment"
                    value={account.next_due_date}
                    hint={`Day ${account.payment_day} each month`}
                />
                <StatCard
                    label="Last payment"
                    value={account.last_payment_date ?? '—'}
                />
            </StatGrid>

            {(account.cnic_front_url || account.cnic_back_url) && (
                <Panel title="CNIC">
                    <div className="flex flex-wrap gap-4 p-4">
                        {[
                            { label: 'Front', url: account.cnic_front_url },
                            { label: 'Back', url: account.cnic_back_url },
                        ].map((side) =>
                            side.url ? (
                                <a
                                    key={side.label}
                                    href={side.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="group space-y-1"
                                >
                                    <img
                                        src={side.url}
                                        alt={`CNIC ${side.label.toLowerCase()}`}
                                        className="h-32 w-52 rounded-md border bg-white object-contain transition group-hover:border-primary"
                                    />
                                    <span className="block text-xs text-muted-foreground">
                                        {side.label} — click to open
                                    </span>
                                </a>
                            ) : (
                                <div
                                    key={side.label}
                                    className="flex h-32 w-52 items-center justify-center rounded-md border border-dashed text-xs text-muted-foreground"
                                >
                                    No {side.label.toLowerCase()} image
                                </div>
                            ),
                        )}
                    </div>
                </Panel>
            )}

            <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
                <Panel title="History">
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
                                {can('records.delete') && (
                                    <TableHead className="w-12" />
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {entries.data.length === 0 && (
                                <EmptyRow
                                    colSpan={can('records.delete') ? 6 : 5}
                                >
                                    No entries yet.
                                </EmptyRow>
                            )}
                            {entries.data.map((entry) => (
                                <TableRow key={entry.id}>
                                    <TableCell>{entry.entry_date}</TableCell>
                                    <TableCell>
                                        <Badge
                                            variant={
                                                entry.type === 'payment'
                                                    ? 'secondary'
                                                    : 'outline'
                                            }
                                        >
                                            {entry.type_label}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="whitespace-normal text-muted-foreground">
                                        {entry.note ?? ''}
                                    </TableCell>
                                    <TableCell>
                                        {entry.user?.name ?? '—'}
                                    </TableCell>
                                    <TableCell
                                        className={`text-right font-medium tabular-nums ${entry.signed_amount < 0 ? 'text-green-600' : ''}`}
                                    >
                                        {entry.signed_amount < 0 ? '−' : '+'}
                                        {formatPkr(
                                            Math.abs(entry.signed_amount),
                                        )}
                                    </TableCell>
                                    {can('records.delete') && (
                                        <TableCell className="text-right">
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
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    <div className="border-t px-4 py-3">
                        <Pagination paginator={entries} />
                    </div>
                </Panel>
                <div className="space-y-6">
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
        </DetailPage>
    );
}
