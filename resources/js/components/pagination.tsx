import { Link, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

const PAGE_SIZES = [10, 25, 50, 100];

/**
 * Result count, rows-per-page selector and page links for a Laravel paginator.
 */
export default function Pagination<T>({
    paginator,
    className,
}: {
    paginator: Paginated<T>;
    className?: string;
}) {
    const { url } = usePage();
    const pageLinks = paginator.links.slice(1, -1);
    const previous = paginator.links[0];
    const next = paginator.links[paginator.links.length - 1];

    function changePageSize(size: string) {
        const current = new URL(url, window.location.origin);
        current.searchParams.set('per_page', size);
        current.searchParams.delete('page');
        router.get(
            current.pathname + current.search,
            {},
            { preserveScroll: true },
        );
    }

    return (
        <div
            className={cn(
                'flex flex-col gap-3 text-sm sm:flex-row sm:items-center sm:justify-between',
                className,
            )}
        >
            <div className="flex items-center gap-4 text-muted-foreground">
                <span>
                    {paginator.total === 0
                        ? 'No results'
                        : `Showing ${paginator.from}–${paginator.to} of ${paginator.total}`}
                </span>
                <label className="flex items-center gap-2">
                    Rows
                    <select
                        aria-label="Rows per page"
                        value={paginator.per_page}
                        onChange={(event) => changePageSize(event.target.value)}
                        className="h-8 rounded-md border bg-background px-2 text-foreground"
                    >
                        {PAGE_SIZES.map((size) => (
                            <option key={size} value={size}>
                                {size}
                            </option>
                        ))}
                    </select>
                </label>
            </div>

            {paginator.last_page > 1 && (
                <nav
                    aria-label="Pagination"
                    className="flex flex-wrap items-center gap-1"
                >
                    <Button
                        variant="outline"
                        size="sm"
                        asChild={Boolean(previous?.url)}
                        disabled={!previous?.url}
                    >
                        {previous?.url ? (
                            <Link href={previous.url} preserveScroll>
                                <ChevronLeft /> Previous
                            </Link>
                        ) : (
                            <span>
                                <ChevronLeft /> Previous
                            </span>
                        )}
                    </Button>
                    {pageLinks.map((link, index) =>
                        link.url ? (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'ghost'}
                                size="sm"
                                className="min-w-8"
                                asChild
                            >
                                <Link
                                    href={link.url}
                                    preserveScroll
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                >
                                    {link.label}
                                </Link>
                            </Button>
                        ) : (
                            <span
                                key={index}
                                className="px-2 text-muted-foreground"
                            >
                                {link.label}
                            </span>
                        ),
                    )}
                    <Button
                        variant="outline"
                        size="sm"
                        asChild={Boolean(next?.url)}
                        disabled={!next?.url}
                    >
                        {next?.url ? (
                            <Link href={next.url} preserveScroll>
                                Next <ChevronRight />
                            </Link>
                        ) : (
                            <span>
                                Next <ChevronRight />
                            </span>
                        )}
                    </Button>
                </nav>
            )}
        </div>
    );
}
