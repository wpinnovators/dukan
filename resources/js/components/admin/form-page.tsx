import { Head, Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types';

const widths = {
    md: 'max-w-3xl',
    lg: 'max-w-5xl',
    xl: 'max-w-6xl',
};

/**
 * Standard form page: header plus a card holding the form's sections and actions.
 */
export default function FormPage({
    title,
    description,
    breadcrumbs,
    width = 'md',
    aside,
    children,
}: {
    title: string;
    description?: string;
    /** Trail after "Dashboard", ending with this page. */
    breadcrumbs: BreadcrumbItem[];
    width?: keyof typeof widths;
    /** Optional notice shown above the form card. */
    aside?: ReactNode;
    children: ReactNode;
}) {
    useBreadcrumbs(breadcrumbs);

    return (
        <>
            <Head title={title} />
            <div
                className={cn(
                    'flex w-full flex-1 flex-col gap-6 p-4 md:p-6',
                    widths[width],
                )}
            >
                <div className="space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {aside}
                <div className="rounded-xl border bg-card">{children}</div>
            </div>
        </>
    );
}

/**
 * A titled group of fields. Fields sit in a grid that aligns to the top,
 * so hints and errors under one field don't push its neighbours out of line.
 */
export function FormSection({
    title,
    description,
    columns = 2,
    children,
}: {
    title?: string;
    description?: string;
    columns?: 1 | 2 | 3 | 4;
    children: ReactNode;
}) {
    const grid = {
        1: '',
        2: 'md:grid-cols-2',
        3: 'md:grid-cols-3',
        4: 'sm:grid-cols-2 lg:grid-cols-4',
    }[columns];

    return (
        <section className="space-y-4 border-b p-4 last:border-b-0 md:p-6">
            {(title || description) && (
                <div className="space-y-1">
                    {title && <h2 className="font-medium">{title}</h2>}
                    {description && (
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
            )}
            <div className={cn('grid items-start gap-x-6 gap-y-5', grid)}>
                {children}
            </div>
        </section>
    );
}

/**
 * Card footer with Cancel and Submit, aligned to the right.
 */
export function FormActions({
    cancelHref,
    submitLabel,
    processing,
    disabled,
    children,
}: {
    cancelHref?: NonNullable<InertiaLinkProps['href']>;
    submitLabel: string;
    processing?: boolean;
    disabled?: boolean;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-center justify-end gap-2 rounded-b-xl border-t bg-muted/30 px-4 py-3 md:px-6">
            {children}
            {cancelHref && (
                <Button type="button" variant="outline" asChild>
                    <Link href={cancelHref}>Cancel</Link>
                </Button>
            )}
            <Button type="submit" disabled={processing || disabled}>
                {processing && <Spinner />}
                {submitLabel}
            </Button>
        </div>
    );
}
