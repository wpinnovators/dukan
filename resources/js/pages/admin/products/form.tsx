import { Form } from '@inertiajs/react';
import ProductController from '@/actions/App/Http/Controllers/Admin/ProductController';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/products';
import type { Option, Product } from '@/types';

type Options = { brands: Option[]; categories: Option[]; units: Option[] };

export default function ProductForm({
    product,
    options,
}: {
    product: Product | null;
    options: Options;
}) {
    return (
        <FormPage
            title={product ? `Edit ${product.name}` : 'Add product'}
            description="Stock is counted in pieces. A unit (box, carton, bag…) holds the number of pieces you set below."
            width="lg"
            breadcrumbs={[
                { title: 'Products', href: index() },
                {
                    title: product ? product.name : 'Add product',
                    href: product
                        ? ProductController.edit(product.id)
                        : ProductController.create(),
                },
            ]}
        >
            <Form
                {...(product
                    ? ProductController.update.form(product.id)
                    : ProductController.store.form())}
            >
                {({ processing, errors }) => (
                    <>
                        <FormSection title="Product">
                            <div className="md:col-span-full">
                                <ImageField
                                    name="image"
                                    label="Product image"
                                    currentUrl={product?.image_url}
                                    error={errors.image}
                                    shape="square"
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
                                    defaultValue={product?.name}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Name (Urdu)"
                                htmlFor="name_ur"
                                error={errors.name_ur}
                            >
                                <Input
                                    id="name_ur"
                                    name="name_ur"
                                    dir="rtl"
                                    defaultValue={product?.name_ur ?? ''}
                                />
                            </FormField>
                        </FormSection>

                        <FormSection title="Classification" columns={4}>
                            <FormField
                                label="Brand"
                                htmlFor="brand_id"
                                error={errors.brand_id}
                            >
                                <OptionSelect
                                    name="brand_id"
                                    options={options.brands}
                                    defaultValue={
                                        product
                                            ? String(product.brand_id)
                                            : null
                                    }
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Category"
                                htmlFor="category_id"
                                error={errors.category_id}
                            >
                                <OptionSelect
                                    name="category_id"
                                    options={options.categories}
                                    defaultValue={
                                        product?.category_id
                                            ? String(product.category_id)
                                            : null
                                    }
                                    placeholder="None"
                                />
                            </FormField>
                            <FormField
                                label="Unit"
                                htmlFor="unit_id"
                                error={errors.unit_id}
                            >
                                <OptionSelect
                                    name="unit_id"
                                    options={options.units}
                                    defaultValue={
                                        product ? String(product.unit_id) : null
                                    }
                                    required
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
                                        product?.is_active === false ? '0' : '1'
                                    }
                                />
                            </FormField>
                        </FormSection>

                        <FormSection
                            title="Barcodes"
                            description="Scan with a barcode scanner, or type the numbers. Both are optional."
                        >
                            <FormField
                                label="Piece barcode"
                                htmlFor="barcode"
                                error={errors.barcode}
                            >
                                <Input
                                    id="barcode"
                                    name="barcode"
                                    defaultValue={product?.barcode ?? ''}
                                />
                            </FormField>
                            <FormField
                                label="Box / carton barcode"
                                htmlFor="unit_barcode"
                                error={errors.unit_barcode}
                            >
                                <Input
                                    id="unit_barcode"
                                    name="unit_barcode"
                                    defaultValue={product?.unit_barcode ?? ''}
                                />
                            </FormField>
                        </FormSection>

                        <FormSection
                            title="Packing, prices & stock"
                            columns={4}
                        >
                            <FormField
                                label="Pieces per unit"
                                htmlFor="pieces_per_unit"
                                error={errors.pieces_per_unit}
                            >
                                <Input
                                    id="pieces_per_unit"
                                    name="pieces_per_unit"
                                    type="number"
                                    min={1}
                                    defaultValue={product?.pieces_per_unit ?? 1}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Cost per unit (Rs)"
                                htmlFor="cost_price"
                                error={errors.cost_price}
                            >
                                <Input
                                    id="cost_price"
                                    name="cost_price"
                                    type="number"
                                    step="0.01"
                                    min={0}
                                    defaultValue={product?.cost_price ?? ''}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Sale price per piece (Rs)"
                                htmlFor="sale_price"
                                error={errors.sale_price}
                            >
                                <Input
                                    id="sale_price"
                                    name="sale_price"
                                    type="number"
                                    step="0.01"
                                    min={0}
                                    defaultValue={product?.sale_price ?? ''}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Reorder level (units)"
                                htmlFor="reorder_level_units"
                                error={errors.reorder_level_units}
                            >
                                <Input
                                    id="reorder_level_units"
                                    name="reorder_level_units"
                                    type="number"
                                    min={0}
                                    defaultValue={
                                        product?.reorder_level_units ?? 0
                                    }
                                />
                            </FormField>
                        </FormSection>

                        <FormActions
                            cancelHref={index()}
                            submitLabel={
                                product ? 'Save changes' : 'Add product'
                            }
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
