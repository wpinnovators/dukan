import { Link, useForm } from '@inertiajs/react';
import DeliveryController from '@/actions/App/Http/Controllers/Admin/DeliveryController';
import PurchaseOrderController from '@/actions/App/Http/Controllers/Admin/PurchaseOrderController';
import FormField from '@/components/admin/form-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import LineItemsEditor from '@/components/admin/line-items-editor';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/deliveries';
import type { LineItem, Option, ProductOption } from '@/types';

const selectClass =
    'h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs';

export default function DeliveryForm({
    order,
    prefill,
    suppliers,
    products,
}: {
    order: { id: number; booker: string } | null;
    prefill: LineItem[];
    suppliers: Option[];
    products: ProductOption[];
}) {
    const form = useForm<{
        purchase_order_id: number | null;
        supplier_id: string;
        invoice_no: string;
        received_on: string;
        note: string;
        items: LineItem[];
    }>({
        purchase_order_id: order?.id ?? null,
        supplier_id: '',
        invoice_no: '',
        received_on: new Date().toISOString().slice(0, 10),
        note: '',
        items: prefill.length
            ? prefill
            : [{ product_id: '', quantity_units: 1, unit_cost: '' }],
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            supplier_id: data.supplier_id || null,
            items: data.items.filter((item) => item.product_id !== ''),
        }));
        form.post(DeliveryController.store.url());
    }

    return (
        <FormPage
            title={
                order
                    ? `Receive delivery for order #${order.id}`
                    : 'Receive stock'
            }
            description="Enter what actually arrived. Short deliveries leave the order open for the rest. Prices update each product's cost."
            width="xl"
            breadcrumbs={[
                { title: 'Deliveries', href: index() },
                { title: 'Receive stock', href: DeliveryController.create() },
            ]}
            aside={
                order ? (
                    <p className="rounded-lg border bg-muted/40 px-4 py-3 text-sm">
                        Receiving against{' '}
                        <Link
                            href={PurchaseOrderController.show(order.id)}
                            className="font-medium underline"
                        >
                            order #{order.id}
                        </Link>{' '}
                        from {order.booker}. Lines are pre-filled with what is
                        still outstanding.
                    </p>
                ) : undefined
            }
        >
            <form onSubmit={submit}>
                <FormSection title="Delivery" columns={3}>
                    <FormField
                        label="Supplier"
                        htmlFor="supplier_id"
                        error={form.errors.supplier_id}
                    >
                        <select
                            id="supplier_id"
                            value={form.data.supplier_id}
                            onChange={(event) =>
                                form.setData('supplier_id', event.target.value)
                            }
                            className={selectClass}
                        >
                            <option value="">Not specified</option>
                            {suppliers.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </FormField>
                    <FormField
                        label="Invoice / bill no."
                        htmlFor="invoice_no"
                        error={form.errors.invoice_no}
                    >
                        <Input
                            id="invoice_no"
                            value={form.data.invoice_no}
                            onChange={(event) =>
                                form.setData('invoice_no', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Received on"
                        htmlFor="received_on"
                        error={form.errors.received_on}
                    >
                        <Input
                            id="received_on"
                            type="date"
                            value={form.data.received_on}
                            onChange={(event) =>
                                form.setData('received_on', event.target.value)
                            }
                        />
                    </FormField>
                </FormSection>

                <FormSection title="Items received" columns={1}>
                    <LineItemsEditor
                        items={form.data.items}
                        onChange={(items) => form.setData('items', items)}
                        products={products}
                        errors={form.errors as Record<string, string>}
                    />
                    <InputError message={form.errors.purchase_order_id} />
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
                    submitLabel="Receive stock"
                    processing={form.processing}
                />
            </form>
        </FormPage>
    );
}
