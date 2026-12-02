import { Head, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import HomeExpenseController from '@/actions/App/Http/Controllers/Admin/HomeExpenseController';
import FormField from '@/components/admin/form-field';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatPkr } from '@/lib/format';
import { index } from '@/routes/admin/home';
import type { ProductOption } from '@/types';

type Row = {
    product_id: number | '';
    quantity: number | '';
    unit: 'piece' | 'unit';
};

export default function HomeItemsForm({
    products,
    people,
}: {
    products: ProductOption[];
    people: string[];
}) {
    const byId = new Map(products.map((product) => [product.id, product]));
    const form = useForm<{
        requested_by: string;
        expense_date: string;
        note: string;
        items: Row[];
    }>({
        requested_by: '',
        expense_date: new Date().toISOString().slice(0, 10),
        note: '',
        items: [{ product_id: '', quantity: 1, unit: 'piece' }],
    });

    function updateRow(index: number, patch: Partial<Row>) {
        form.setData(
            'items',
            form.data.items.map((row, i) =>
                i === index ? { ...row, ...patch } : row,
            ),
        );
    }

    function lineTotal(row: Row): number {
        const product =
            row.product_id === '' ? undefined : byId.get(row.product_id);

        if (!product) {
            return 0;
        }

        const pieces =
            Number(row.quantity || 0) *
            (row.unit === 'unit' ? product.pieces_per_unit : 1);

        return pieces * Number(product.sale_price);
    }

    const total = form.data.items.reduce((sum, row) => sum + lineTotal(row), 0);
    const errors = form.errors as Record<string, string | undefined>;

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            items: data.items.filter((row) => row.product_id !== ''),
        }));
        form.post(HomeExpenseController.storeItems.url());
    }

    return (
        <>
            <Head title="Items taken home" />
            <form
                onSubmit={submit}
                className="flex max-w-4xl flex-1 flex-col gap-6 p-4"
            >
                <Heading
                    title="Items taken home"
                    description="Valued at the sale price and removed from stock."
                />
                <div className="grid gap-6 sm:grid-cols-2">
                    <FormField
                        label="Requested by"
                        htmlFor="requested_by"
                        error={errors.requested_by}
                    >
                        <Input
                            id="requested_by"
                            list="home-people"
                            value={form.data.requested_by}
                            onChange={(event) =>
                                form.setData('requested_by', event.target.value)
                            }
                            required
                        />
                        <datalist id="home-people">
                            {people.map((person) => (
                                <option key={person} value={person} />
                            ))}
                        </datalist>
                    </FormField>
                    <FormField
                        label="Date"
                        htmlFor="expense_date"
                        error={errors.expense_date}
                    >
                        <Input
                            id="expense_date"
                            type="date"
                            value={form.data.expense_date}
                            onChange={(event) =>
                                form.setData('expense_date', event.target.value)
                            }
                        />
                    </FormField>
                </div>

                <div className="space-y-3">
                    {form.data.items.map((row, index) => {
                        const product =
                            row.product_id === ''
                                ? undefined
                                : byId.get(row.product_id);

                        return (
                            <div
                                key={index}
                                className="grid gap-2 rounded-md border p-2 sm:grid-cols-[1fr_6rem_9rem_7rem_2.5rem] sm:items-start"
                            >
                                <div>
                                    <select
                                        aria-label="Product"
                                        value={row.product_id}
                                        onChange={(event) =>
                                            updateRow(index, {
                                                product_id:
                                                    event.target.value === ''
                                                        ? ''
                                                        : Number(
                                                              event.target
                                                                  .value,
                                                          ),
                                            })
                                        }
                                        className="h-9 w-full rounded-md border bg-transparent px-3 text-sm"
                                    >
                                        <option value="">
                                            Choose an item…
                                        </option>
                                        {products.map((option) => (
                                            <option
                                                key={option.id}
                                                value={option.id}
                                            >
                                                {option.name} —{' '}
                                                {formatPkr(option.sale_price)}
                                                /pc
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={
                                            errors[`items.${index}.product_id`]
                                        }
                                    />
                                </div>
                                <div>
                                    <Input
                                        aria-label="Quantity"
                                        type="number"
                                        min={1}
                                        value={row.quantity}
                                        onChange={(event) =>
                                            updateRow(index, {
                                                quantity:
                                                    event.target.value === ''
                                                        ? ''
                                                        : Number(
                                                              event.target
                                                                  .value,
                                                          ),
                                            })
                                        }
                                    />
                                    <InputError
                                        message={
                                            errors[`items.${index}.quantity`]
                                        }
                                    />
                                </div>
                                <select
                                    aria-label="Quantity in"
                                    value={row.unit}
                                    onChange={(event) =>
                                        updateRow(index, {
                                            unit: event.target
                                                .value as Row['unit'],
                                        })
                                    }
                                    className="h-9 rounded-md border bg-transparent px-3 text-sm"
                                >
                                    <option value="piece">Pieces</option>
                                    <option value="unit">
                                        {product?.unit ?? 'Boxes'}
                                        {product
                                            ? ` (${product.pieces_per_unit} pcs)`
                                            : ''}
                                    </option>
                                </select>
                                <span className="self-center text-right text-sm font-medium">
                                    {formatPkr(lineTotal(row))}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Remove line"
                                    onClick={() =>
                                        form.setData(
                                            'items',
                                            form.data.items.filter(
                                                (_, i) => i !== index,
                                            ),
                                        )
                                    }
                                >
                                    <Trash2 className="text-destructive" />
                                </Button>
                            </div>
                        );
                    })}
                    <InputError message={errors.items} />
                    <div className="flex items-center justify-between">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                form.setData('items', [
                                    ...form.data.items,
                                    {
                                        product_id: '',
                                        quantity: 1,
                                        unit: 'piece',
                                    },
                                ])
                            }
                        >
                            <Plus /> Add item
                        </Button>
                        <span className="font-medium">
                            Total: {formatPkr(total)}
                        </span>
                    </div>
                </div>

                <FormField label="Note" htmlFor="note" error={errors.note}>
                    <Input
                        id="note"
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                    />
                </FormField>
                <div>
                    <Button disabled={form.processing}>Save</Button>
                </div>
            </form>
        </>
    );
}

HomeItemsForm.layout = {
    breadcrumbs: [{ title: 'Home expenses', href: index() }],
};
