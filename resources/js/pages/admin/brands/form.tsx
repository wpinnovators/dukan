import { Form, Head } from '@inertiajs/react';
import BrandController from '@/actions/App/Http/Controllers/Admin/BrandController';
import FormField from '@/components/admin/form-field';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/brands';
import type { Brand } from '@/types';

export default function BrandForm({ brand }: { brand: Brand | null }) {
    const title = brand ? `Edit ${brand.name}` : 'Add brand';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title={title}
                    description="Link bookers and suppliers to this brand from their own pages."
                />
                <Form
                    {...(brand
                        ? BrandController.update.form(brand.id)
                        : BrandController.store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                label="Brand name"
                                htmlFor="name"
                                error={errors.name}
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={brand?.name}
                                    placeholder="e.g. Hilal Foods"
                                    required
                                />
                            </FormField>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <FormField
                                    label="Company"
                                    htmlFor="company"
                                    error={errors.company}
                                >
                                    <Input
                                        id="company"
                                        name="company"
                                        defaultValue={brand?.company ?? ''}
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
                                        defaultValue={brand?.phone ?? ''}
                                    />
                                </FormField>
                            </div>
                            <FormField
                                label="Notes"
                                htmlFor="notes"
                                error={errors.notes}
                            >
                                <Input
                                    id="notes"
                                    name="notes"
                                    defaultValue={brand?.notes ?? ''}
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
                                        brand?.is_active === false ? '0' : '1'
                                    }
                                />
                            </FormField>
                            <Button disabled={processing}>
                                {brand ? 'Save changes' : 'Add brand'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BrandForm.layout = {
    breadcrumbs: [{ title: 'Brands', href: index() }],
};
