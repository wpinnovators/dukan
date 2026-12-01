import { Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index } from '@/routes/admin/users';
import type { Paginated, StaffUser } from '@/types';

export default function UsersIndex({
    users,
    filters,
}: {
    users: Paginated<StaffUser>;
    filters: { search: string };
}) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters.search);

    function submitSearch(event: React.FormEvent) {
        event.preventDefault();
        router.get(
            index.url(),
            { search: search || undefined },
            { preserveState: true, replace: true },
        );
    }

    function remove(user: StaffUser) {
        if (confirm(`Remove ${user.name}? This cannot be undone.`)) {
            router.delete(UserController.destroy.url(user.id), {
                preserveScroll: true,
            });
        }
    }

    return (
        <>
            <Head title="Users" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Users"
                        description="Staff accounts and their roles"
                    />
                    <Button asChild>
                        <Link href={UserController.create()}>
                            <Plus /> Add user
                        </Link>
                    </Button>
                </div>

                <form onSubmit={submitSearch} className="max-w-sm">
                    <Input
                        type="search"
                        placeholder="Search name, email or phone…"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                    />
                </form>

                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Phone</TableHead>
                            <TableHead>Role</TableHead>
                            <TableHead>Status</TableHead>
                            <TableHead className="text-right">
                                Actions
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.data.length === 0 && (
                            <TableRow>
                                <TableCell
                                    colSpan={6}
                                    className="py-8 text-center text-muted-foreground"
                                >
                                    No users found.
                                </TableCell>
                            </TableRow>
                        )}
                        {users.data.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell className="font-medium">
                                    {user.name}
                                </TableCell>
                                <TableCell>{user.email ?? '—'}</TableCell>
                                <TableCell>{user.phone ?? '—'}</TableCell>
                                <TableCell className="capitalize">
                                    {user.role ?? '—'}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        variant={
                                            user.is_active
                                                ? 'secondary'
                                                : 'destructive'
                                        }
                                    >
                                        {user.is_active ? 'Active' : 'Inactive'}
                                    </Badge>
                                </TableCell>
                                <TableCell className="space-x-1 text-right">
                                    <Button variant="ghost" size="icon" asChild>
                                        <Link
                                            href={UserController.edit(user.id)}
                                            aria-label={`Edit ${user.name}`}
                                        >
                                            <Pencil />
                                        </Link>
                                    </Button>
                                    {user.id !== auth.user.id && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            onClick={() => remove(user)}
                                            aria-label={`Remove ${user.name}`}
                                        >
                                            <Trash2 className="text-destructive" />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <Pagination paginator={users} />
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users', href: index() }],
};
