import { Form, Head } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/admin/users';
import type { Option, StaffUser } from '@/types';

export default function UserForm({
    user,
    roles,
}: {
    user: StaffUser | null;
    roles: Option[];
}) {
    const isEdit = user !== null;
    const formProps = isEdit
        ? UserController.update.form(user.id)
        : UserController.store.form();

    return (
        <>
            <Head title={isEdit ? `Edit ${user.name}` : 'Add user'} />
            <div className="flex max-w-xl flex-1 flex-col gap-4 p-4">
                <Heading
                    title={isEdit ? `Edit ${user.name}` : 'Add user'}
                    description="Salesmen sign in to the mobile app with their phone or email."
                />

                <Form {...formProps} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">Phone</Label>
                                    <Input
                                        id="phone"
                                        name="phone"
                                        inputMode="tel"
                                        placeholder="03001234567"
                                        defaultValue={user?.phone ?? ''}
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                        defaultValue={user?.email ?? ''}
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <div className="grid gap-2 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="role">Role</Label>
                                    <Select
                                        name="role"
                                        defaultValue={user?.role ?? 'salesman'}
                                    >
                                        <SelectTrigger id="role">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((role) => (
                                                <SelectItem
                                                    key={role.value}
                                                    value={role.value}
                                                >
                                                    {role.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.role} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="is_active">Status</Label>
                                    <Select
                                        name="is_active"
                                        defaultValue={
                                            user?.is_active === false
                                                ? '0'
                                                : '1'
                                        }
                                    >
                                        <SelectTrigger id="is_active">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="1">
                                                Active
                                            </SelectItem>
                                            <SelectItem value="0">
                                                Inactive
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.is_active} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {isEdit
                                        ? 'New password (leave blank to keep)'
                                        : 'Password'}
                                </Label>
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autoComplete="new-password"
                                    required={!isEdit}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <Button disabled={processing}>
                                {isEdit ? 'Save changes' : 'Add user'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

UserForm.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
