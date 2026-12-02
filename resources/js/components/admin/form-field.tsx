import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export default function FormField({
    label,
    htmlFor,
    error,
    hint,
    hideLabel = false,
    className,
    children,
}: {
    label: string;
    htmlFor?: string;
    error?: string;
    hint?: string;
    /** Keep the label for screen readers only (e.g. when a section title already names the field). */
    hideLabel?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label
                htmlFor={htmlFor}
                className={hideLabel ? 'sr-only' : undefined}
            >
                {label}
            </Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}
