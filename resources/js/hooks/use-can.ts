import { usePage } from '@inertiajs/react';

/**
 * Check the signed-in user's permissions (shared from HandleInertiaRequests).
 */
export function useCan(): (permission?: string) => boolean {
    const { auth } = usePage().props;
    const permissions = auth.permissions ?? [];

    return (permission?: string) =>
        !permission || permissions.includes(permission);
}
