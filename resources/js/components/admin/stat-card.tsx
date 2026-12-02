import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Tone = 'default' | 'success' | 'warning' | 'danger';

const toneClasses: Record<Tone, string> = {
    default: 'bg-muted text-muted-foreground',
    success: 'bg-green-500/10 text-green-600 dark:text-green-400',
    warning: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
    danger: 'bg-destructive/10 text-destructive',
};

export default function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    tone = 'default',
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    icon?: LucideIcon;
    tone?: Tone;
}) {
    return (
        <Card className="gap-0 py-4">
            <CardContent className="flex items-start justify-between gap-3 px-4">
                <div className="min-w-0 space-y-1">
                    <p className="truncate text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {label}
                    </p>
                    <p className="truncate text-xl font-semibold tabular-nums sm:text-2xl">
                        {value}
                    </p>
                    {hint && (
                        <p className="text-xs text-muted-foreground">{hint}</p>
                    )}
                </div>
                {Icon && (
                    <span
                        className={cn(
                            'hidden size-9 shrink-0 items-center justify-center rounded-lg sm:flex',
                            toneClasses[tone],
                        )}
                    >
                        <Icon className="size-4" />
                    </span>
                )}
            </CardContent>
        </Card>
    );
}

/** Responsive grid for StatCards (up to 4 per row). */
export function StatGrid({ children }: { children: ReactNode }) {
    return (
        <div className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            {children}
        </div>
    );
}
