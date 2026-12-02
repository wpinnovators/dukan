import type { LucideIcon } from 'lucide-react';
import { ImagePlus, Trash2, Undo2 } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

const MAX_BYTES = 5 * 1024 * 1024;

/**
 * Image upload for Inertia <Form>: a native file input named `name` (sent as multipart)
 * plus a hidden `remove_{name}` flag. Shows the current image, previews a new one, and
 * lets the user remove it.
 */
export default function ImageField({
    name,
    label,
    currentUrl,
    error,
    hint = 'JPG, PNG or WebP, up to 5 MB.',
    shape = 'circle',
    aspect = 'square',
    icon: Icon = ImagePlus,
}: {
    name: string;
    label: string;
    currentUrl?: string | null;
    error?: string;
    hint?: string;
    shape?: 'circle' | 'square';
    /** "card" previews a wide ID-card shaped box (for CNIC images). */
    aspect?: 'square' | 'card';
    icon?: LucideIcon;
}) {
    const id = useId();
    const input = useRef<HTMLInputElement>(null);
    const [preview, setPreview] = useState<string | null>(null);
    const [removed, setRemoved] = useState(false);
    const [localError, setLocalError] = useState<string | null>(null);

    useEffect(
        () => () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [preview],
    );

    function choose(event: React.ChangeEvent<HTMLInputElement>) {
        const file = event.target.files?.[0];
        setLocalError(null);

        if (!file) {
            return;
        }

        if (file.size > MAX_BYTES) {
            setLocalError(
                'This image is larger than 5 MB. Please choose a smaller one.',
            );
            event.target.value = '';

            return;
        }

        setRemoved(false);
        setPreview(URL.createObjectURL(file));
    }

    function clearSelection() {
        if (input.current) {
            input.current.value = '';
        }

        setPreview(null);
    }

    const shown = preview ?? (removed ? null : currentUrl);
    const box =
        aspect === 'card'
            ? 'h-24 w-40 rounded-md'
            : cn('size-24', shape === 'circle' ? 'rounded-full' : 'rounded-md');

    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            <div className="flex items-center gap-4">
                <button
                    type="button"
                    onClick={() => input.current?.click()}
                    className={cn(
                        'flex shrink-0 items-center justify-center overflow-hidden border border-dashed bg-muted text-muted-foreground transition-colors hover:border-primary',
                        box,
                    )}
                    aria-label={`Choose ${label.toLowerCase()}`}
                >
                    {shown ? (
                        <img
                            src={shown}
                            alt={label}
                            className={cn(
                                'size-full',
                                shape === 'square' || aspect === 'card'
                                    ? 'bg-white object-contain'
                                    : 'object-cover',
                            )}
                        />
                    ) : (
                        <Icon className="size-8" aria-hidden />
                    )}
                </button>
                <div className="space-y-2">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => input.current?.click()}
                        >
                            <ImagePlus /> {shown ? 'Change' : 'Upload'}
                        </Button>
                        {preview && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={clearSelection}
                            >
                                <Undo2 /> Undo
                            </Button>
                        )}
                        {!preview && currentUrl && !removed && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setRemoved(true)}
                            >
                                <Trash2 className="text-destructive" /> Remove
                            </Button>
                        )}
                        {removed && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setRemoved(false)}
                            >
                                <Undo2 /> Keep image
                            </Button>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {removed
                            ? 'The image will be removed when you save.'
                            : hint}
                    </p>
                </div>
            </div>
            <input
                ref={input}
                id={id}
                type="file"
                name={name}
                accept="image/jpeg,image/png,image/webp"
                className="sr-only"
                onChange={choose}
            />
            {removed && (
                <input type="hidden" name={`remove_${name}`} value="1" />
            )}
            <InputError message={localError ?? error} />
        </div>
    );
}
