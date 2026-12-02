import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { cn } from '@/lib/utils';

/**
 * Segmented link group for quick filters (All / Low stock / …).
 */
export default function FilterTabs({
    items,
}: {
    items: {
        label: string;
        href: NonNullable<InertiaLinkProps['href']>;
        active: boolean;
        count?: number;
    }[];
}) {
    return (
        <div className="inline-flex h-9 items-center rounded-lg bg-muted p-1 text-sm">
            {items.map((item) => (
                <Link
                    key={item.label}
                    href={item.href}
                    preserveScroll
                    className={cn(
                        'flex h-7 items-center gap-1.5 rounded-md px-3 font-medium text-muted-foreground transition-colors hover:text-foreground',
                        item.active &&
                            'bg-background text-foreground shadow-sm',
                    )}
                >
                    {item.label}
                    {item.count !== undefined && (
                        <span className="rounded-full bg-muted-foreground/15 px-1.5 text-xs tabular-nums">
                            {item.count}
                        </span>
                    )}
                </Link>
            ))}
        </div>
    );
}
