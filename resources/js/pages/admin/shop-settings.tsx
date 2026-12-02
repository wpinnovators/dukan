import { useForm } from '@inertiajs/react';
import ShopSettingsController from '@/actions/App/Http/Controllers/Admin/ShopSettingsController';
import FormField from '@/components/admin/form-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { edit } from '@/routes/admin/shop-settings';
import type { ShopSettings } from '@/types';

export default function ShopSettingsPage({
    settings,
}: {
    settings: ShopSettings;
}) {
    const form = useForm({
        cash_denominations: settings.cash_denominations.join(', '),
        opening_savings: String(settings.opening_savings),
        monthly_home_allowance: String(settings.monthly_home_allowance),
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            cash_denominations: data.cash_denominations
                .split(/[\s,]+/)
                .filter(Boolean)
                .map(Number),
        }));
        form.put(ShopSettingsController.update.url(), { preserveScroll: true });
    }

    const errors = form.errors as Record<string, string | undefined>;
    const denominationError =
        errors.cash_denominations ??
        Object.entries(errors).find(([key]) =>
            key.startsWith('cash_denominations.'),
        )?.[1];

    return (
        <FormPage
            title="Shop settings"
            description="Business rules used by daily cash and home expenses."
            breadcrumbs={[{ title: 'Shop settings', href: edit() }]}
        >
            <form onSubmit={submit}>
                <FormSection title="Daily cash" columns={1}>
                    <FormField
                        label="Notes to count (Rs)"
                        htmlFor="cash_denominations"
                        error={denominationError}
                        hint="Separate with commas, e.g. 5000, 1000, 500, 100, 50, 20, 10"
                    >
                        <Input
                            id="cash_denominations"
                            value={form.data.cash_denominations}
                            onChange={(event) =>
                                form.setData(
                                    'cash_denominations',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </FormSection>
                <FormSection title="Savings & home allowance">
                    <FormField
                        label="Opening savings at home (Rs)"
                        htmlFor="opening_savings"
                        error={errors.opening_savings}
                        hint="Savings before you started using the system."
                    >
                        <Input
                            id="opening_savings"
                            type="number"
                            min={0}
                            value={form.data.opening_savings}
                            onChange={(event) =>
                                form.setData(
                                    'opening_savings',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                    <FormField
                        label="Monthly home allowance (Rs)"
                        htmlFor="monthly_home_allowance"
                        error={errors.monthly_home_allowance}
                        hint="Items (at sale price) plus cash the family may take each month."
                    >
                        <Input
                            id="monthly_home_allowance"
                            type="number"
                            min={0}
                            value={form.data.monthly_home_allowance}
                            onChange={(event) =>
                                form.setData(
                                    'monthly_home_allowance',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </FormSection>
                <FormActions
                    cancelHref={dashboard()}
                    submitLabel="Save settings"
                    processing={form.processing}
                />
            </form>
        </FormPage>
    );
}
