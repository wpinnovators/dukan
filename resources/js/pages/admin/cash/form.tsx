import { router, useForm } from '@inertiajs/react';
import CashClosingController from '@/actions/App/Http/Controllers/Admin/CashClosingController';
import { Panel } from '@/components/admin/detail-page';
import FormField from '@/components/admin/form-field';
import FormPage, { FormActions } from '@/components/admin/form-page';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import { formatPkr } from '@/lib/format';
import { create, index } from '@/routes/admin/cash';
import type { CashClosing } from '@/types';

export default function CashForm({
    date,
    denominations,
    openingFloat,
    khataCashReceived,
    existing,
}: {
    date: string;
    denominations: number[];
    openingFloat: number;
    khataCashReceived: number;
    existing: CashClosing | null;
}) {
    const can = useCan();
    const locked = existing?.status === 'finalized' && !can('cash.finalize');

    const form = useForm<{
        closing_date: string;
        counts: Record<string, number | ''>;
        coins_amount: string;
        kept_in_shop: string;
        note: string;
    }>({
        closing_date: date,
        counts: Object.fromEntries(
            denominations.map((note) => [
                String(note),
                existing?.counts?.[String(note)] ?? '',
            ]),
        ),
        coins_amount: existing ? String(Number(existing.coins_amount)) : '',
        kept_in_shop: existing ? String(Number(existing.kept_in_shop)) : '',
        note: existing?.note ?? '',
    });

    const counted =
        denominations.reduce(
            (sum, note) => sum + note * Number(form.data.counts[note] || 0),
            0,
        ) + Number(form.data.coins_amount || 0);
    const sales = counted - openingFloat - khataCashReceived;
    const takenHome = counted - Number(form.data.kept_in_shop || 0);
    const errors = form.errors as Record<string, string | undefined>;

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            counts: Object.fromEntries(
                Object.entries(data.counts).map(([note, count]) => [
                    note,
                    Number(count || 0),
                ]),
            ),
        }));
        form.post(CashClosingController.store.url());
    }

    return (
        <FormPage
            title="Count the cash"
            description="Enter how many of each note are in the drawer."
            width="lg"
            breadcrumbs={[
                { title: 'Daily cash', href: index() },
                { title: `Count ${date}`, href: create({ query: { date } }) },
            ]}
            aside={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="flex items-center gap-2 text-sm">
                        Day
                        <Input
                            type="date"
                            value={date}
                            max={new Date().toISOString().slice(0, 10)}
                            className="w-44"
                            onChange={(event) =>
                                router.get(create.url(), {
                                    date: event.target.value,
                                })
                            }
                        />
                    </label>
                    {existing && (
                        <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm">
                            Already counted
                            {existing.submitted_by &&
                                ` by ${existing.submitted_by.name}`}
                            {existing.status === 'finalized'
                                ? ' and finalized.'
                                : ' — saving again corrects it.'}
                        </p>
                    )}
                </div>
            }
        >
            <form onSubmit={submit}>
                <div className="grid gap-6 p-4 md:p-6 lg:grid-cols-[1fr_18rem]">
                    <div className="space-y-2">
                        <div className="grid grid-cols-[6rem_1fr_7rem] gap-3 px-1 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            <span>Note</span>
                            <span>How many</span>
                            <span className="text-right">Amount</span>
                        </div>
                        {denominations.map((note) => (
                            <div
                                key={note}
                                className="grid grid-cols-[6rem_1fr_7rem] items-center gap-3"
                            >
                                <label
                                    htmlFor={`note-${note}`}
                                    className="font-medium tabular-nums"
                                >
                                    Rs {note.toLocaleString()}
                                </label>
                                <Input
                                    id={`note-${note}`}
                                    type="number"
                                    min={0}
                                    inputMode="numeric"
                                    placeholder="0"
                                    disabled={locked}
                                    value={form.data.counts[note]}
                                    onChange={(event) =>
                                        form.setData('counts', {
                                            ...form.data.counts,
                                            [note]:
                                                event.target.value === ''
                                                    ? ''
                                                    : Number(
                                                          event.target.value,
                                                      ),
                                        })
                                    }
                                />
                                <span className="text-right text-sm text-muted-foreground tabular-nums">
                                    {formatPkr(
                                        note *
                                            Number(form.data.counts[note] || 0),
                                    )}
                                </span>
                            </div>
                        ))}
                        <div className="grid grid-cols-[6rem_1fr_7rem] items-center gap-3 border-t pt-2">
                            <label
                                htmlFor="coins_amount"
                                className="font-medium"
                            >
                                Coins (Rs)
                            </label>
                            <Input
                                id="coins_amount"
                                type="number"
                                min={0}
                                placeholder="0"
                                disabled={locked}
                                value={form.data.coins_amount}
                                onChange={(event) =>
                                    form.setData(
                                        'coins_amount',
                                        event.target.value,
                                    )
                                }
                            />
                            <span className="text-right text-sm text-muted-foreground tabular-nums">
                                {formatPkr(form.data.coins_amount)}
                            </span>
                        </div>
                        <InputError message={errors.counts} />
                    </div>

                    <div className="space-y-5">
                        <Panel>
                            <dl className="space-y-2 p-4 text-sm">
                                <div className="flex justify-between">
                                    <dt>Cash counted</dt>
                                    <dd className="font-medium tabular-nums">
                                        {formatPkr(counted)}
                                    </dd>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <dt>− Kept from yesterday</dt>
                                    <dd className="tabular-nums">
                                        {formatPkr(openingFloat)}
                                    </dd>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <dt>− Khata cash received</dt>
                                    <dd className="tabular-nums">
                                        {formatPkr(khataCashReceived)}
                                    </dd>
                                </div>
                                <div className="flex justify-between border-t pt-2 text-base font-semibold">
                                    <dt>Today's sales</dt>
                                    <dd className="tabular-nums">
                                        {formatPkr(sales)}
                                    </dd>
                                </div>
                            </dl>
                        </Panel>
                        <FormField
                            label="Keep in shop for change (Rs)"
                            htmlFor="kept_in_shop"
                            error={errors.kept_in_shop}
                            hint={`Taken home: ${formatPkr(takenHome)}`}
                        >
                            <Input
                                id="kept_in_shop"
                                type="number"
                                min={0}
                                placeholder="0"
                                disabled={locked}
                                value={form.data.kept_in_shop}
                                onChange={(event) =>
                                    form.setData(
                                        'kept_in_shop',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            label="Note"
                            htmlFor="note"
                            error={errors.note}
                        >
                            <Input
                                id="note"
                                disabled={locked}
                                value={form.data.note}
                                onChange={(event) =>
                                    form.setData('note', event.target.value)
                                }
                            />
                        </FormField>
                        <InputError message={errors.closing_date} />
                    </div>
                </div>
                <FormActions
                    cancelHref={index()}
                    submitLabel={existing ? 'Save correction' : 'Save count'}
                    processing={form.processing}
                    disabled={locked}
                />
            </form>
        </FormPage>
    );
}
