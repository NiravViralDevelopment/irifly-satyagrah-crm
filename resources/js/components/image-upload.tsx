import { router } from '@inertiajs/react';
import { ImageUp, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

/**
 * Upload or remove one picture (a profile photo or a group logo). Choosing a
 * file uploads it straight away; the server shrinks it and drops EXIF data.
 */
export function ImageUpload({
    current,
    fallback,
    field,
    uploadUrl,
    removeUrl,
    shape,
    label,
    hint,
}: {
    current: string | null | undefined;
    /** Shown when there is no picture: initials or an icon. */
    fallback: ReactNode;
    /** The form field the server expects: photo or logo. */
    field: string;
    uploadUrl: string;
    removeUrl: string;
    shape: 'circle' | 'tile';
    label: string;
    hint: string;
}) {
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const upload = (file: File) => {
        if (file.size > 5 * 1024 * 1024) {
            setError('The picture must be 5 MB or smaller.');

            return;
        }

        setError(null);
        router.post(
            uploadUrl,
            { [field]: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onError: (errors) =>
                    setError(
                        errors[field] ??
                            'The picture could not be uploaded. Try another.',
                    ),
            },
        );
    };

    return (
        <div className="flex flex-wrap items-center gap-5">
            <span
                className={cn(
                    'flex shrink-0 items-center justify-center overflow-hidden border border-line bg-surface-sunken',
                    shape === 'circle'
                        ? 'size-20 rounded-full'
                        : 'size-20 rounded-xl bg-white p-1.5',
                )}
            >
                {current ? (
                    <img
                        src={current}
                        alt=""
                        className={cn(
                            'size-full',
                            shape === 'circle'
                                ? 'object-cover'
                                : 'object-contain',
                        )}
                    />
                ) : (
                    fallback
                )}
            </span>
            <div className="flex min-w-0 flex-col gap-2">
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy}
                        onClick={() => input.current?.click()}
                    >
                        {busy ? <Spinner /> : <ImageUp />}
                        {current ? `Change ${label}` : `Upload ${label}`}
                    </Button>
                    {current && (
                        <Button
                            type="button"
                            variant="ghost"
                            disabled={busy}
                            className="text-coral-ink"
                            onClick={() =>
                                router.delete(removeUrl, {
                                    preserveScroll: true,
                                    onStart: () => setBusy(true),
                                    onFinish: () => setBusy(false),
                                })
                            }
                        >
                            <Trash2 />
                            Remove
                        </Button>
                    )}
                </div>
                <p
                    className={cn(
                        'text-xs',
                        error ? 'text-coral-ink' : 'text-ink-muted',
                    )}
                    role={error ? 'alert' : undefined}
                >
                    {error ?? hint}
                </p>
                <input
                    ref={input}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    className="sr-only"
                    tabIndex={-1}
                    aria-label={`Choose ${label}`}
                    onChange={(e) => {
                        const file = e.target.files?.[0];
                        e.target.value = '';

                        if (file) {
                            upload(file);
                        }
                    }}
                />
            </div>
        </div>
    );
}
