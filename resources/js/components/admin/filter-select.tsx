import { router } from '@inertiajs/react';
import type { Option } from '@/types';

/**
 * Toolbar filter that reloads the list with ?{name}=value (empty = all).
 */
export default function FilterSelect({
    name,
    value,
    options,
    allLabel,
    url,
    query = {},
}: {
    name: string;
    value: string;
    options: Option[];
    allLabel: string;
    url: string;
    /** Other current filters to keep. */
    query?: Record<string, string | number | boolean | undefined>;
}) {
    return (
        <select
            aria-label={allLabel}
            value={value}
            onChange={(event) =>
                router.get(
                    url,
                    { ...query, [name]: event.target.value || undefined },
                    { preserveState: true, replace: true },
                )
            }
            className="h-9 rounded-md border bg-background px-3 text-sm shadow-xs"
        >
            <option value="">{allLabel}</option>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
