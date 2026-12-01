import { Head, Link, router } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import Pagination from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types';

/**
 * Standard admin list page: heading, optional "add" button, search box, content and pagination.
 */
export default function IndexPage<T>({
    title,
    description,
    createHref,
    createLabel = 'Add',
    searchUrl,
    search,
    searchPlaceholder = 'Search…',
    extraFilters,
    paginator,
    children,
}: {
    title: string;
    description?: string;
    createHref?: NonNullable<InertiaLinkProps['href']> | null;
    createLabel?: string;
    searchUrl?: string;
    search?: string;
    searchPlaceholder?: string;
    extraFilters?: Record<string, string | number | boolean | undefined>;
    paginator?: Paginated<T>;
    children: ReactNode;
}) {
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
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading title={title} description={description} />
                    {createHref && (
                        <Button asChild>
                            <Link href={createHref}>
                                <Plus /> {createLabel}
                            </Link>
                        </Button>
                    )}
                </div>

                {searchUrl && (
                    <form onSubmit={submit} className="max-w-sm">
                        <Input
                            type="search"
                            placeholder={searchPlaceholder}
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                        />
                    </form>
                )}

                {children}

                {paginator && <Pagination paginator={paginator} />}
            </div>
        </>
    );
}
