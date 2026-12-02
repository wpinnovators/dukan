import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';

const sizes = {
    xs: 'size-6 text-[10px]',
    sm: 'size-8 text-xs',
    md: 'size-10 text-sm',
    lg: 'size-16 text-lg',
    xl: 'size-24 text-2xl',
};

/**
 * Photo, logo or product image with a fallback: initials for people, an icon for things.
 */
export default function EntityAvatar({
    src,
    name,
    icon: Icon,
    shape = 'circle',
    size = 'sm',
    className,
}: {
    src?: string | null;
    name: string;
    /** Shown instead of initials when there is no image (brands, products). */
    icon?: LucideIcon;
    shape?: 'circle' | 'square';
    size?: keyof typeof sizes;
    className?: string;
}) {
    const getInitials = useInitials();
    const [failed, setFailed] = useState(false);
    const rounded = shape === 'circle' ? 'rounded-full' : 'rounded-md';

    return (
        <span
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center overflow-hidden border bg-muted font-medium text-muted-foreground',
                sizes[size],
                rounded,
                className,
            )}
        >
            {src && !failed ? (
                <img
                    src={src}
                    alt={name}
                    loading="lazy"
                    className={cn(
                        'size-full',
                        shape === 'square'
                            ? 'bg-white object-contain'
                            : 'object-cover',
                    )}
                    onError={() => setFailed(true)}
                />
            ) : Icon ? (
                <Icon className="size-1/2" aria-hidden />
            ) : (
                <span aria-hidden>{getInitials(name)}</span>
            )}
        </span>
    );
}

/**
 * Avatar followed by a primary line and an optional secondary line (for table cells).
 */
export function EntityCell({
    src,
    name,
    icon,
    shape,
    secondary,
    children,
}: {
    src?: string | null;
    name: string;
    icon?: LucideIcon;
    shape?: 'circle' | 'square';
    secondary?: React.ReactNode;
    children?: React.ReactNode;
}) {
    return (
        <div className="flex items-center gap-3">
            <EntityAvatar
                src={src}
                name={name}
                icon={icon}
                shape={shape}
                size="md"
            />
            <div className="min-w-0">
                <div className="truncate font-medium">{children ?? name}</div>
                {secondary && (
                    <div className="truncate text-xs text-muted-foreground">
                        {secondary}
                    </div>
                )}
            </div>
        </div>
    );
}
