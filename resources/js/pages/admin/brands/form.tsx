import { Form } from '@inertiajs/react';
import BrandController from '@/actions/App/Http/Controllers/Admin/BrandController';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/brands';
import type { Brand } from '@/types';

export default function BrandForm({ brand }: { brand: Brand | null }) {
    return (
        <FormPage
            title={brand ? `Edit ${brand.name}` : 'Add brand'}
            description="Link bookers and suppliers to this brand from their own pages."
            breadcrumbs={[
                { title: 'Brands', href: index() },
                {
                    title: brand ? brand.name : 'Add brand',
                    href: brand
                        ? BrandController.edit(brand.id)
                        : BrandController.create(),
                },
            ]}
        >
            <Form
                {...(brand
                    ? BrandController.update.form(brand.id)
                    : BrandController.store.form())}
            >
                {({ processing, errors }) => (
                    <>
                        <FormSection title="Brand details">
                            <div className="md:col-span-full">
                                <ImageField
                                    name="logo"
                                    label="Logo"
                                    currentUrl={brand?.logo_url}
                                    error={errors.logo}
                                    shape="square"
                                />
                            </div>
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
                            <FormField
                                label="Notes"
                                htmlFor="notes"
                                error={errors.notes}
                                className="md:col-span-2"
                            >
                                <Input
                                    id="notes"
                                    name="notes"
                                    defaultValue={brand?.notes ?? ''}
                                />
                            </FormField>
                        </FormSection>
                        <FormActions
                            cancelHref={index()}
                            submitLabel={brand ? 'Save changes' : 'Add brand'}
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
