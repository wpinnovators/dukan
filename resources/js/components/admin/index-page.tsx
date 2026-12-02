import { Head, Link, router } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import Pagination from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useBreadcrumbs } from '@/hooks/use-breadcrumbs';
import type { BreadcrumbItem, Paginated } from '@/types';

/**
 * Standard admin list page:
 *   header (title, description, actions) → summary cards → toolbar (search + filters)
 *   → extra content → framed table with pagination footer.
 */
export default function IndexPage<T>({
    title,
    description,
    breadcrumbs,
    createHref,
    createLabel = 'Add',
    actions,
    stats,
    searchUrl,
    search,
    searchPlaceholder = 'Search…',
    extraFilters,
    filters,
    before,
    paginator,
    footer,
    children,
}: {
    title: string;
    description?: string;
    /** Trail after "Dashboard"; defaults to just this page. */
    breadcrumbs?: BreadcrumbItem[];
    createHref?: NonNullable<InertiaLinkProps['href']> | null;
    createLabel?: string;
    actions?: ReactNode;
    stats?: ReactNode;
    searchUrl?: string;
    search?: string;
    searchPlaceholder?: string;
    /** Current filter values kept when searching. */
    extraFilters?: Record<string, string | number | boolean | undefined>;
    /** Filter controls shown next to the search box. */
    filters?: ReactNode;
    /** Content between the toolbar and the table (e.g. alert panels). */
    before?: ReactNode;
    paginator?: Paginated<T>;
    /** Footer shown inside the table frame when there is no paginator. */
    footer?: ReactNode;
    children: ReactNode;
}) {
    useBreadcrumbs(
        breadcrumbs ?? (searchUrl ? [{ title, href: searchUrl }] : []),
    );

    const [term, setTerm] = useState(search ?? '');

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (!searchUrl) {
            return;
        }

        router.get(
            searchUrl,
            { ...extraFilters, search: term || undefined },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title={title} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        {description && (
                            <p className="max-w-2xl text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        {actions}
                        {createHref && (
                            <Button asChild>
                                <Link href={createHref}>
                                    <Plus /> {createLabel}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {stats}

                {(searchUrl || filters) && (
                    <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                        {searchUrl && (
                            <form
                                onSubmit={submit}
                                className="relative w-full sm:w-80"
                            >
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="search"
                                    aria-label="Search"
                                    placeholder={searchPlaceholder}
                                    value={term}
                                    onChange={(event) =>
                                        setTerm(event.target.value)
                                    }
                                    className="pl-9"
                                />
                            </form>
                        )}
                        {filters && (
                            <div className="flex flex-wrap items-center gap-2">
                                {filters}
                            </div>
                        )}
                    </div>
                )}

                {before}

                <div className="overflow-hidden rounded-xl border bg-card">
                    {children}
                    {(paginator || footer) && (
                        <div className="border-t px-4 py-3">
                            {paginator ? (
                                <Pagination paginator={paginator} />
                            ) : (
                                footer
                            )}
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}
