import { Form } from '@inertiajs/react';
import { IdCard } from 'lucide-react';
import KhataController from '@/actions/App/Http/Controllers/Admin/KhataController';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/khata';
import type { KhataAccount } from '@/types';

export default function KhataForm({
    account,
}: {
    account: KhataAccount | null;
}) {
    return (
        <FormPage
            title={account ? `Edit ${account.full_name}` : 'Open a khata'}
            breadcrumbs={[
                { title: 'Khata', href: index() },
                ...(account
                    ? [
                          {
                              title: account.full_name,
                              href: KhataController.show(account.id),
                          },
                      ]
                    : []),
                {
                    title: account ? 'Edit' : 'Open khata',
                    href: account
                        ? KhataController.edit(account.id)
                        : KhataController.create(),
                },
            ]}
        >
            <Form
                {...(account
                    ? KhataController.update.form(account.id)
                    : KhataController.store.form())}
            >
                {({ processing, errors }) => (
                    <>
                        <FormSection title="Customer">
                            <div className="md:col-span-full">
                                <ImageField
                                    name="avatar"
                                    label="Photo"
                                    currentUrl={account?.avatar_url}
                                    error={errors.avatar}
                                    shape="circle"
                                />
                            </div>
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
                        </FormSection>
                        <FormSection
                            title="CNIC"
                            description="Photos of the customer's national ID card. Kept private — only staff with khata access can view them."
                        >
                            <ImageField
                                name="cnic_front"
                                label="Front side"
                                currentUrl={account?.cnic_front_url}
                                error={errors.cnic_front}
                                aspect="card"
                                icon={IdCard}
                            />
                            <ImageField
                                name="cnic_back"
                                label="Back side"
                                currentUrl={account?.cnic_back_url}
                                error={errors.cnic_back}
                                aspect="card"
                                icon={IdCard}
                            />
                        </FormSection>
                        <FormSection title="Credit terms" columns={3}>
                            <FormField
                                label="Monthly limit (Rs)"
                                htmlFor="monthly_limit"
                                error={errors.monthly_limit}
                                hint="0 = no limit. Going over shows a warning."
                            >
                                <Input
                                    id="monthly_limit"
                                    name="monthly_limit"
                                    type="number"
                                    min={0}
                                    defaultValue={account?.monthly_limit ?? '0'}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Payment day of month"
                                htmlFor="payment_day"
                                error={errors.payment_day}
                                hint="e.g. 5 = the 5th. 31 = last day of the month."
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
                                    defaultValue={account?.notes ?? ''}
                                />
                            </FormField>
                        </FormSection>
                        <FormActions
                            cancelHref={
                                account
                                    ? KhataController.show(account.id)
                                    : index()
                            }
                            submitLabel={
                                account ? 'Save changes' : 'Open khata'
                            }
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
