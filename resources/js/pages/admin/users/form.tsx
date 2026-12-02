import { Form } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import FormField from '@/components/admin/form-field';
import ImageField from '@/components/admin/image-field';
import FormPage, {
    FormActions,
    FormSection,
} from '@/components/admin/form-page';
import OptionSelect, { activeOptions } from '@/components/admin/option-select';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/users';
import type { Option, StaffUser } from '@/types';

export default function UserForm({
    user,
    roles,
}: {
    user: StaffUser | null;
    roles: Option[];
}) {
    const title = user ? `Edit ${user.name}` : 'Add user';

    return (
        <FormPage
            title={title}
            description="Salesmen sign in to the mobile app with their phone or email."
            breadcrumbs={[
                { title: 'Users', href: index() },
                {
                    title: user ? user.name : 'Add user',
                    href: user
                        ? UserController.edit(user.id)
                        : UserController.create(),
                },
            ]}
        >
            <Form
                {...(user
                    ? UserController.update.form(user.id)
                    : UserController.store.form())}
            >
                {({ processing, errors }) => (
                    <>
                        <FormSection title="Profile">
                            <div className="md:col-span-full">
                                <ImageField
                                    name="avatar"
                                    label="Photo"
                                    currentUrl={user?.avatar_url}
                                    error={errors.avatar}
                                    shape="circle"
                                />
                            </div>
                            <FormField
                                label="Full name"
                                htmlFor="name"
                                error={errors.name}
                                className="md:col-span-2"
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name}
                                    required
                                />
                            </FormField>
                            <FormField
                                label="Phone"
                                htmlFor="phone"
                                error={errors.phone}
                                hint="Used to sign in to the mobile app."
                            >
                                <Input
                                    id="phone"
                                    name="phone"
                                    inputMode="tel"
                                    placeholder="03001234567"
                                    defaultValue={user?.phone ?? ''}
                                />
                            </FormField>
                            <FormField
                                label="Email"
                                htmlFor="email"
                                error={errors.email}
                                hint="Needed to sign in to this admin panel."
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user?.email ?? ''}
                                />
                            </FormField>
                        </FormSection>
                        <FormSection title="Access">
                            <FormField
                                label="Role"
                                htmlFor="role"
                                error={errors.role}
                            >
                                <OptionSelect
                                    name="role"
                                    options={roles}
                                    defaultValue={user?.role ?? 'salesman'}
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
                                        user?.is_active === false ? '0' : '1'
                                    }
                                />
                            </FormField>
                            <FormField
                                label={user ? 'New password' : 'Password'}
                                htmlFor="password"
                                error={errors.password}
                                hint={
                                    user
                                        ? 'Leave blank to keep the current password.'
                                        : undefined
                                }
                            >
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autoComplete="new-password"
                                    required={!user}
                                />
                            </FormField>
                        </FormSection>
                        <FormActions
                            cancelHref={index()}
                            submitLabel={user ? 'Save changes' : 'Add user'}
                            processing={processing}
                        />
                    </>
                )}
            </Form>
        </FormPage>
    );
}
