import { Head, useForm } from '@inertiajs/react';
import ShopSettingsController from '@/actions/App/Http/Controllers/Admin/ShopSettingsController';
import FormField from '@/components/admin/form-field';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
        <>
            <Head title="Shop settings" />
            <form
                onSubmit={submit}
                className="flex max-w-xl flex-1 flex-col gap-6 p-4"
            >
                <Heading
                    title="Shop settings"
                    description="Business rules used by daily cash and home expenses."
                />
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
                <FormField
                    label="Opening savings at home (Rs)"
                    htmlFor="opening_savings"
                    error={errors.opening_savings}
                    hint="Savings before you started using the system. Added to the savings total."
                >
                    <Input
                        id="opening_savings"
                        type="number"
                        min={0}
                        value={form.data.opening_savings}
                        onChange={(event) =>
                            form.setData('opening_savings', event.target.value)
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
                <div>
                    <Button disabled={form.processing}>Save settings</Button>
                </div>
            </form>
        </>
    );
}

ShopSettingsPage.layout = {
    breadcrumbs: [{ title: 'Shop settings', href: edit() }],
};
