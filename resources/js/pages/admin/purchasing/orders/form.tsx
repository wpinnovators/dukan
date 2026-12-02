import { useForm } from '@inertiajs/react';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import FormField from '@/components/admin/form-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import LineItemsEditor from '@/components/admin/line-items-editor';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/purchase-orders';
import type { LineItem, Option, ProductOption, PurchaseOrder } from '@/types';

type BookerOption = Option & { brand_ids: number[] };

const selectClass =
    'h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs';

export default function OrderForm({
    order,
    prefill,
    bookers,
    products,
}: {
    order: PurchaseOrder | null;
    prefill: { booker_id: string; items: LineItem[] } | null;
    bookers: BookerOption[];
    products: ProductOption[];
}) {
    const form = useForm<{
        booker_id: string;
        order_date: string;
        expected_date: string;
        note: string;
        items: LineItem[];
    }>({
        booker_id: order?.booker
            ? String(order.booker.id)
            : (prefill?.booker_id ?? ''),
        order_date: order?.order_date ?? new Date().toISOString().slice(0, 10),
        expected_date: order?.expected_date ?? '',
        note: order?.note ?? '',
        items:
            order?.items?.map((item) => ({
                product_id: item.product_id,
                quantity_units: item.quantity_units,
                unit_cost: item.unit_cost,
            })) ??
            (prefill?.items.length
                ? prefill.items
                : [{ product_id: '', quantity_units: 1, unit_cost: '' }]),
    });

    const booker = bookers.find((b) => b.value === form.data.booker_id);
    const bookerProducts = booker
        ? products.filter((p) => booker.brand_ids.includes(p.brand_id))
        : [];

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            items: data.items.filter((item) => item.product_id !== ''),
        }));

        if (order) {
            form.put(PurchaseOrderController.update.url(order.id));
        } else {
            form.post(PurchaseOrderController.store.url());
        }
    }

    return (
        <FormPage
            title={order ? `Edit order #${order.id}` : 'New purchase order'}
            description="Choose the booker first — only products of their brands are listed."
            width="xl"
            breadcrumbs={[
                { title: 'Purchase orders', href: index() },
                ...(order
                    ? [
                          {
                              title: `Order #${order.id}`,
                              href: PurchaseOrderController.show(order.id),
                          },
                      ]
                    : []),
                {
                    title: order ? 'Edit' : 'New order',
                    href: order
                        ? PurchaseOrderController.edit(order.id)
                        : PurchaseOrderController.create(),
                },
            ]}
        >
            <form onSubmit={submit}>
                <FormSection title="Order" columns={3}>
                    <FormField
                        label="Booker"
                        htmlFor="booker_id"
                        error={form.errors.booker_id}
                    >
                        <select
                            id="booker_id"
                            value={form.data.booker_id}
                            onChange={(event) =>
                                form.setData('booker_id', event.target.value)
                            }
                            className={selectClass}
                            required
                        >
                            <option value="">Choose a booker…</option>
                            {bookers.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField
                        label="Order date"
                        htmlFor="order_date"
                        error={form.errors.order_date}
                    >
                        <Input
                            id="order_date"
                            type="date"
                            value={form.data.order_date}
                            onChange={(event) =>
                                form.setData('order_date', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Expected delivery"
                        htmlFor="expected_date"
                        error={form.errors.expected_date}
                    >
                        <Input
                            id="expected_date"
                            type="date"
                            value={form.data.expected_date}
                            onChange={(event) =>
                                form.setData(
                                    'expected_date',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </FormSection>

                <FormSection title="Items" columns={1}>
                    {booker ? (
                        <LineItemsEditor
                            items={form.data.items}
                            onChange={(items) => form.setData('items', items)}
                            products={bookerProducts}
                            errors={form.errors as Record<string, string>}
                        />
                    ) : (
                        <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                            Choose a booker to add items.
                        </p>
                    )}
                </FormSection>

                <FormSection columns={1}>
                    <FormField
                        label="Note"
                        htmlFor="note"
                        error={form.errors.note}
                    >
                        <Input
                            id="note"
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                        />
                    </FormField>
                </FormSection>

                <FormActions
                    cancelHref={
                        order ? PurchaseOrderController.show(order.id) : index()
                    }
                    submitLabel={order ? 'Save order' : 'Place order'}
                    processing={form.processing}
                />
            </form>
        </FormPage>
    );
}
