import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Option } from '@/types';

/**
 * A Radix select that submits with native forms (via `name`).
 */
export default function OptionSelect({
    id,
    name,
    options,
    defaultValue,
    placeholder = 'Select…',
    required,
}: {
    id?: string;
    name: string;
    options: Option[];
    defaultValue?: string | null;
    placeholder?: string;
    required?: boolean;
}) {
    return (
        <Select
            name={name}
            defaultValue={defaultValue ?? undefined}
            required={required}
        >
            <SelectTrigger id={id ?? name} className="w-full">
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

export const activeOptions: Option[] = [
    { value: '1', label: 'Active' },
    { value: '0', label: 'Inactive' },
];
