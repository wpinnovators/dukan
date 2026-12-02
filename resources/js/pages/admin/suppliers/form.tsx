import { Form } from '@inertiajs/react';
import SupplierController from '@/actions/App/Http/Controllers/Admin/SupplierController';
import CheckboxGroup from '@/components/admin/checkbox-group';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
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
    return (
        <FormPage
            title={record ? `Edit ${record.name}` : 'Add supplier'}
            width="lg"
            breadcrumbs={[
                { title: 'Suppliers', href: index() },
                {
                    title: record ? record.name : 'Add supplier',
                    href: record
                        ? SupplierController.edit(record.id)
                        : SupplierController.create(),
                },
            ]}
        >
            <Form
                {...(record
                    ? SupplierController.update.form(record.id)
                    : SupplierController.store.form())}
            >
                {({ processing, errors }) => (
                    <>
                        <FormSection title="Contact">
                            <div className="md:col-span-full">
                                <ImageField
                                    name="avatar"
                                    label="Photo"
                                    currentUrl={record?.avatar_url}
                                    error={errors.avatar}
                                    shape="circle"
                                />
                            </div>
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
                                    placeholder="03001234567"
                                    defaultValue={record?.phone ?? ''}
                                />
                            </FormField>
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
                        </FormSection>

                        <FormSection
                            title="Brands"
                            description="Brands this supplier delivers for."
                            columns={1}
                        >
                            <FormField
                                label="Brands"
                                hideLabel
                                error={errors.brand_ids}
                            >
                                <CheckboxGroup
                                    name="brand_ids"
                                    columns={3}
                                    options={brands}
                                    defaultValues={(record?.brands ?? []).map(
                                        (b) => String(b.id),
                                    )}
                                />
                            </FormField>
                        </FormSection>
                        <FormSection columns={1}>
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
                        </FormSection>
                        <FormActions
                            cancelHref={index()}
                            submitLabel={
                                record ? 'Save changes' : 'Add supplier'
                            }
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
