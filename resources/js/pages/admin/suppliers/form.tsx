import { Form, Head } from '@inertiajs/react';
import SupplierController from '@/actions/App/Http/Controllers/Admin/SupplierController';
import CheckboxGroup from '@/components/admin/checkbox-group';
import FormField from '@/components/admin/form-field';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

import { index } from '@/routes/admin/suppliers';
import type { Supplier, Option } from '@/types';

export default function SupplierForm({
    supplier: record,
    brands,
}: {
    supplier: Supplier | null;
    brands: Option[];
}) {
    const title = record ? `Edit ${record.name}` : 'Add supplier';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-1 flex-col gap-4 p-4">
                <Heading title={title} />
                <Form
                    {...(record
                        ? SupplierController.update.form(record.id)
                        : SupplierController.store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <FormField
                                    label="Name"
                                    htmlFor="name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={record?.name}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    label="Phone"
                                    htmlFor="phone"
                                    error={errors.phone}
                                >
                                    <Input
                                        id="phone"
                                        name="phone"
                                        inputMode="tel"
                                        defaultValue={record?.phone ?? ''}
                                    />
                                </FormField>
                            </div>
                            <FormField
                                label="Distributor / company"
                                htmlFor="company"
                                error={errors.company}
                            >
                                <Input
                                    id="company"
                                    name="company"
                                    defaultValue={record?.company ?? ''}
                                />
                            </FormField>

                            <FormField label="Brands" error={errors.brand_ids}>
                                <CheckboxGroup
                                    name="brand_ids"
                                    columns={3}
                                    options={brands}
                                    defaultValues={(record?.brands ?? []).map(
                                        (b) => String(b.id),
                                    )}
                                />
                            </FormField>
                            <FormField
                                label="Notes"
                                htmlFor="notes"
                                error={errors.notes}
                            >
                                <Input
                                    id="notes"
                                    name="notes"
                                    defaultValue={record?.notes ?? ''}
                                />
                            </FormField>
                            <FormField
                                label="Status"
                                htmlFor="is_active"
                                error={errors.is_active}
                            >
                                <OptionSelect
                                    name="is_active"
                                    options={activeOptions}
                                    defaultValue={
                                        record?.is_active === false ? '0' : '1'
                                    }
                                />
                            </FormField>
                            <Button disabled={processing}>
                                {record ? 'Save changes' : 'Add supplier'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

SupplierForm.layout = {
    breadcrumbs: [{ title: 'Suppliers', href: index() }],
};
