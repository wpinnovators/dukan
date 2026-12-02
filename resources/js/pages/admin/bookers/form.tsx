import { Form } from '@inertiajs/react';
import BookerController from '@/actions/App/Http/Controllers/Admin/BookerController';
import CheckboxGroup from '@/components/admin/checkbox-group';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import { Input } from '@/components/ui/input';
import { WEEKDAYS } from '@/lib/format';
import { index } from '@/routes/admin/bookers';
import type { Booker, Option } from '@/types';

export default function BookerForm({
    booker: record,
    brands,
}: {
    booker: Booker | null;
    brands: Option[];
}) {
    return (
        <FormPage
            title={record ? `Edit ${record.name}` : 'Add booker'}
            width="lg"
            breadcrumbs={[
                { title: 'Bookers', href: index() },
                {
                    title: record ? record.name : 'Add booker',
                    href: record
                        ? BookerController.edit(record.id)
                        : BookerController.create(),
                },
            ]}
        >
            <Form
                {...(record
                    ? BookerController.update.form(record.id)
                    : BookerController.store.form())}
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
                            title="Visit days"
                            description="The weekdays this booker comes to take orders. Used for the “What to order” list."
                            columns={1}
                        >
                            <FormField
                                label="Visit days"
                                error={errors.visit_days}
                            >
                                <CheckboxGroup
                                    name="visit_days"
                                    columns={7}
                                    options={WEEKDAYS.map((day, i) => ({
                                        value: String(i),
                                        label: day.slice(0, 3),
                                    }))}
                                    defaultValues={(
                                        record?.visit_days ?? []
                                    ).map(String)}
                                />
                            </FormField>
                        </FormSection>
                        <FormSection
                            title="Brands"
                            description="Only these brands' products can be ordered from this booker."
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
                            submitLabel={record ? 'Save changes' : 'Add booker'}
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
