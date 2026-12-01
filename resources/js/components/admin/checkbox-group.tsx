import type { Option } from '@/types';

/**
 * Native checkboxes that submit as an array (`name[]`), for use inside Inertia <Form>.
 */
export default function CheckboxGroup({
    name,
    options,
    defaultValues = [],
    columns = 2,
}: {
    name: string;
    options: Option[];
    defaultValues?: string[];
    columns?: 2 | 3 | 4 | 7;
}) {
    const grid = {
        2: 'sm:grid-cols-2',
        3: 'sm:grid-cols-3',
        4: 'sm:grid-cols-4',
        7: 'grid-cols-4 sm:grid-cols-7',
    }[columns];

    if (options.length === 0) {
        return <p className="text-sm text-muted-foreground">None available.</p>;
    }

    return (
        <div className={`grid gap-2 ${grid}`}>
            {options.map((option) => (
                <label
                    key={option.value}
                    className="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm has-checked:border-primary has-checked:bg-primary/5"
                >
                    <input
                        type="checkbox"
                        name={`${name}[]`}
                        value={option.value}
                        defaultChecked={defaultValues.includes(option.value)}
                        className="size-4 accent-primary"
                    />
                    {option.label}
                </label>
            ))}
        </div>
    );
}
