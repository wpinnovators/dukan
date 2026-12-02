import { usePage } from '@inertiajs/react';
import { ShieldCheck, UserCheck, UserX, Users } from 'lucide-react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import EmptyRow from '@/components/admin/empty-row';
import { EntityCell } from '@/components/admin/entity-avatar';
import IndexPage from '@/components/admin/index-page';
import RowActions from '@/components/admin/row-actions';
import StatCard, { StatGrid } from '@/components/admin/stat-card';
import StatusBadge from '@/components/admin/status-badge';
import { Badge } from '@/components/ui/badge';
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

type Stats = {
    total: number;
    administrators: number;
    salesmen: number;
    inactive: number;
};

export default function UsersIndex({
    users,
    filters,
    stats,
}: {
    users: Paginated<StaffUser>;
    filters: { search: string };
    stats: Stats;
}) {
    const { auth } = usePage().props;

    return (
        <IndexPage
            title="Users"
            description="Staff accounts and their roles. Salesmen sign in to the mobile app with their phone or email."
            createHref={UserController.create()}
            createLabel="Add user"
            searchUrl={index.url()}
            search={filters.search}
            searchPlaceholder="Search name, email or phone…"
            paginator={users}
            stats={
                <StatGrid>
                    <StatCard
                        label="Staff accounts"
                        value={stats.total}
                        icon={Users}
                    />
                    <StatCard
                        label="Administrators"
                        value={stats.administrators}
                        icon={ShieldCheck}
                    />
                    <StatCard
                        label="Salesmen"
                        value={stats.salesmen}
                        icon={UserCheck}
                        tone="success"
                    />
                    <StatCard
                        label="Inactive"
                        value={stats.inactive}
                        icon={UserX}
                        tone={stats.inactive > 0 ? 'warning' : 'default'}
                    />
                </StatGrid>
            }
        >
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Phone</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead className="text-right">Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.data.length === 0 && (
                        <EmptyRow colSpan={6}>No users found.</EmptyRow>
                    )}
                    {users.data.map((user) => (
                        <TableRow key={user.id}>
                            <TableCell>
                                <EntityCell
                                    src={user.avatar_url}
                                    name={user.name}
                                    secondary={
                                        user.id === auth.user.id
                                            ? 'You'
                                            : undefined
                                    }
                                />
                            </TableCell>
                            <TableCell>{user.email ?? '—'}</TableCell>
                            <TableCell>{user.phone ?? '—'}</TableCell>
                            <TableCell>
                                <Badge variant="outline" className="capitalize">
                                    {user.role ?? '—'}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                <StatusBadge active={user.is_active} />
                            </TableCell>
                            <TableCell>
                                <RowActions
                                    label={user.name}
                                    editHref={UserController.edit(user.id)}
                                    deleteUrl={
                                        user.id === auth.user.id
                                            ? undefined
                                            : UserController.destroy.url(
                                                  user.id,
                                              )
                                    }
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </IndexPage>
    );
}
