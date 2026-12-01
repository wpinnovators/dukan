import { Form, Head } from '@inertiajs/react';
import BookerController from '@/actions/App/Http/Controllers/Admin/BookerController';
import CheckboxGroup from '@/components/admin/checkbox-group';
import FormField from '@/components/admin/form-field';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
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
    const title = record ? `Edit ${record.name}` : 'Add booker';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-1 flex-col gap-4 p-4">
                <Heading title={title} />
                <Form
                    {...(record
                        ? BookerController.update.form(record.id)
                        : BookerController.store.form())}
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
                            <FormField
                                label="Visit days"
                                error={errors.visit_days}
                                hint="The weekdays this booker comes to take orders."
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
                                {record ? 'Save changes' : 'Add booker'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BookerForm.layout = {
    breadcrumbs: [{ title: 'Bookers', href: index() }],
};
