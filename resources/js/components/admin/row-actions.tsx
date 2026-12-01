import { Link, router } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';

/**
 * Edit / delete buttons for a table row. Delete only shows for users who may delete records.
 */
export default function RowActions({
    label,
    editHref,
    deleteUrl,
}: {
    label: string;
    editHref?: NonNullable<InertiaLinkProps['href']>;
    deleteUrl?: string;
}) {
    const can = useCan();

    function remove() {
        if (deleteUrl && confirm(`Delete ${label}? This cannot be undone.`)) {
            router.delete(deleteUrl, { preserveScroll: true });
        }
    }

    return (
        <div className="flex justify-end gap-1">
            {editHref && (
                <Button variant="ghost" size="icon" asChild>
                    <Link href={editHref} aria-label={`Edit ${label}`}>
                        <Pencil />
                    </Link>
                </Button>
            )}
            {deleteUrl && can('records.delete') && (
                <Button
                    variant="ghost"
                    size="icon"
                    onClick={remove}
                    aria-label={`Delete ${label}`}
                >
                    <Trash2 className="text-destructive" />
                </Button>
            )}
        </div>
    );
}
