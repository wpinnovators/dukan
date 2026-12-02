import { Form, Head } from '@inertiajs/react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import FormField from '@/components/admin/form-field';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/khata';
import type { KhataAccount } from '@/types';

export default function KhataForm({
    account,
}: {
    account: KhataAccount | null;
}) {
    const title = account ? `Edit ${account.full_name}` : 'Open a khata';

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-1 flex-col gap-4 p-4">
                <Heading title={title} />
                <Form
                    {...(account
                        ? KhataController.update.form(account.id)
                        : KhataController.store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <FormField
                                    label="First name"
                                    htmlFor="first_name"
                                    error={errors.first_name}
                                >
                                    <Input
                                        id="first_name"
                                        name="first_name"
                                        defaultValue={account?.first_name}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    label="Last name"
                                    htmlFor="last_name"
                                    error={errors.last_name}
                                >
                                    <Input
                                        id="last_name"
                                        name="last_name"
                                        defaultValue={account?.last_name ?? ''}
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-6 sm:grid-cols-2">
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
                                        defaultValue={account?.phone}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    label="Address"
                                    htmlFor="address"
                                    error={errors.address}
                                >
                                    <Input
                                        id="address"
                                        name="address"
                                        defaultValue={account?.address ?? ''}
                                    />
                                </FormField>
                            </div>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <FormField
                                    label="Monthly limit (Rs)"
                                    htmlFor="monthly_limit"
                                    error={errors.monthly_limit}
                                    hint="0 means no limit. Going over shows a warning."
                                >
                                    <Input
                                        id="monthly_limit"
                                        name="monthly_limit"
                                        type="number"
                                        min={0}
                                        step="1"
                                        defaultValue={
                                            account?.monthly_limit ?? '0'
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    label="Payment day of month"
                                    htmlFor="payment_day"
                                    error={errors.payment_day}
                                    hint="e.g. 5 = pays on the 5th. 31 = last day of the month."
                                >
                                    <Input
                                        id="payment_day"
                                        name="payment_day"
                                        type="number"
                                        min={1}
                                        max={31}
                                        defaultValue={account?.payment_day ?? 1}
                                        required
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
                                    defaultValue={account?.notes ?? ''}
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
                                        account?.is_active === false ? '0' : '1'
                                    }
                                />
                            </FormField>
                            <Button disabled={processing}>
                                {account ? 'Save changes' : 'Open khata'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

KhataForm.layout = {
    breadcrumbs: [{ title: 'Khata', href: index() }],
};
