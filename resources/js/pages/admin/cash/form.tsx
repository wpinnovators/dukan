import { Head, router, useForm } from '@inertiajs/react';
import CashClosingController from '@/actions/App/Http/Controllers/Admin/CashClosingController';
import FormField from '@/components/admin/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

    const errors = form.errors as Record<string, string | undefined>;

    return (
        <>
            <Head title={`Cash count ${date}`} />
            <form
                onSubmit={submit}
                className="flex max-w-4xl flex-1 flex-col gap-6 p-4"
            >
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <Heading
                        title="Count the cash"
                        description="Enter how many of each note are in the drawer."
                    />
                    <label className="grid gap-1 text-sm">
                        Day
                        <Input
                            type="date"
                            value={date}
                            max={new Date().toISOString().slice(0, 10)}
                            onChange={(event) =>
                                router.get(create.url(), {
                                    date: event.target.value,
                                })
                            }
                        />
                    </label>
                </div>
                {existing && (
                    <p className="rounded-md border bg-muted/40 p-3 text-sm">
                        This day was already counted
                        {existing.submitted_by &&
                            ` by ${existing.submitted_by.name}`}
                        {existing.status === 'finalized'
                            ? ' and finalized.'
                            : '. Saving again will correct it.'}
                    </p>
                )}

                <div className="grid gap-6 lg:grid-cols-[1fr_18rem]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Notes</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {denominations.map((note) => (
                                <div
                                    key={note}
                                    className="grid grid-cols-[6rem_1fr_8rem] items-center gap-3"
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
                                                              event.target
                                                                  .value,
                                                          ),
                                            })
                                        }
                                    />
                                    <span className="text-right text-sm text-muted-foreground tabular-nums">
                                        {formatPkr(
                                            note *
                                                Number(
                                                    form.data.counts[note] || 0,
                                                ),
                                        )}
                                    </span>
                                </div>
                            ))}
                            <div className="grid grid-cols-[6rem_1fr_8rem] items-center gap-3">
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
                                <span />
                            </div>
                            <InputError message={errors.counts} />
                        </CardContent>
                    </Card>

                    <div className="space-y-4">
                        <Card>
                            <CardContent className="space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <span>Cash counted</span>
                                    <span className="font-medium tabular-nums">
                                        {formatPkr(counted)}
                                    </span>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <span>− Kept from yesterday</span>
                                    <span className="tabular-nums">
                                        {formatPkr(openingFloat)}
                                    </span>
                                </div>
                                <div className="flex justify-between text-muted-foreground">
                                    <span>− Khata cash received</span>
                                    <span className="tabular-nums">
                                        {formatPkr(khataCashReceived)}
                                    </span>
                                </div>
                                <div className="flex justify-between border-t pt-2 text-base font-semibold">
                                    <span>Today's sales</span>
                                    <span className="tabular-nums">
                                        {formatPkr(sales)}
                                    </span>
                                </div>
                            </CardContent>
                        </Card>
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
                        <Button
                            className="w-full"
                            disabled={form.processing || locked}
                        >
                            {existing ? 'Save correction' : 'Save count'}
                        </Button>
                    </div>
                </div>
            </form>
        </>
    );
}

CashForm.layout = {
    breadcrumbs: [{ title: 'Daily cash', href: index() }],
};
