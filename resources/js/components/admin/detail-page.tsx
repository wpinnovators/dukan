import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { BreadcrumbItem } from '@/types';

/**
 * Header (title, meta, actions) for show/report pages; content follows.
 */
export default function DetailPage({
    title,
    description,
    meta,
    media,
    actions,
    breadcrumbs,
    children,
}: {
    title: string;
    description?: ReactNode;
    meta?: ReactNode;
    /** Photo/logo shown before the title. */
    media?: ReactNode;
    actions?: ReactNode;
    breadcrumbs: BreadcrumbItem[];
    children: ReactNode;
}) {
    useBreadcrumbs(breadcrumbs);

    return (
        <>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-center gap-4">
                        {media}
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {title}
                                </h1>
                                {meta}
                            </div>
                            {description && (
                                <p className="text-sm text-muted-foreground">
                                    {description}
                                </p>
                            )}
                        </div>
                    </div>
                    {actions && (
                        <div className="flex flex-wrap items-center gap-2">
                            {actions}
                        </div>
                    )}
                </div>
                {children}
            </div>
        </>
    );
}

/** Bordered panel used for tables on detail pages. */
export function Panel({
    title,
    actions,
    children,
}: {
    title?: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="overflow-hidden rounded-xl border bg-card">
            {(title || actions) && (
                <div className="flex items-center justify-between gap-2 border-b px-4 py-3">
                    {title && <h2 className="font-medium">{title}</h2>}
                    {actions}
                </div>
            )}
            {children}
        </div>
    );
}
