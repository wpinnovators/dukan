import { setLayoutProps } from '@inertiajs/react';
import { useLayoutEffect } from 'react';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

function hrefKey(item: BreadcrumbItem): string {
    return typeof item.href === 'string' ? item.href : item.href.url;
}

/**
 * Set the header breadcrumbs for the current page. "Dashboard" is always prepended.
 * Inertia resets layout props on navigation, so each page only needs to set its own trail.
 */
export function useBreadcrumbs(items: BreadcrumbItem[]): void {
    const key = items.map((item) => `${item.title}|${hrefKey(item)}`).join('>');

    useLayoutEffect(() => {
        setLayoutProps<{ breadcrumbs: BreadcrumbItem[] }>({
            breadcrumbs: [{ title: 'Dashboard', href: dashboard() }, ...items],
        });
        // `key` captures the items' content.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [key]);
}
