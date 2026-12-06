import { router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    ImagePlus,
    Star,
    Trash2,
} from 'lucide-react';
import type { DragEvent } from 'react';
import { useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import {
    destroy as destroyImage,
    store as storeImages,
    update as updateImage,
} from '@/routes/properties/images';
import type { PropertyImage } from '@/types/crm';

const ACCEPT = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_BYTES = 10 * 1024 * 1024;

/**
 * The listing's photos: a large view with a strip of thumbnails. People who can
 * edit the listing add photos (button or drag and drop), choose the cover,
 * reorder and remove them.
 */
export function PhotoGallery({
    propertyId,
    images,
    canEdit,
    maxPhotos,
}: {
    propertyId: number;
    images: PropertyImage[];
    canEdit: boolean;
    maxPhotos: number;
}) {
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [uploading, setUploading] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [dragging, setDragging] = useState(false);
    const [removing, setRemoving] = useState<PropertyImage | null>(null);
    const input = useRef<HTMLInputElement>(null);

    const index = Math.max(
        0,
        images.findIndex((i) => i.id === selectedId),
    );
    const current = images[index] ?? null;
    const room = maxPhotos - images.length;

    const upload = (list: FileList | File[]) => {
        const files = Array.from(list);
        setError(null);

        const wrong = files.find((f) => !ACCEPT.includes(f.type));
        const large = files.find((f) => f.size > MAX_BYTES);

        if (wrong) {
            setError(`${wrong.name} is not a JPG, PNG or WebP photo.`);

            return;
        }

        if (large) {
            setError(`${large.name} is larger than 10 MB.`);

            return;
        }

        if (files.length > room) {
            setError(
                room > 0
                    ? `You can add ${room} more ${room === 1 ? 'photo' : 'photos'} to this listing.`
                    : `This listing already has ${maxPhotos} photos. Remove some to add more.`,
            );

            return;
        }

        if (files.length === 0) {
            return;
        }

        setUploading(0);
        router.post(
            storeImages(propertyId).url,
            { photos: files },
            {
                forceFormData: true,
                preserveScroll: true,
                onProgress: (e) => setUploading(e?.percentage ?? null),
                onError: (errors) =>
                    setError(
                        Object.values(errors)[0] ??
                            'The photos could not be uploaded. Try again.',
                    ),
                onFinish: () => {
                    setUploading(null);

                    if (input.current) {
                        input.current.value = '';
                    }
                },
            },
        );
    };

    const act = (image: PropertyImage, action: 'cover' | 'earlier' | 'later') =>
        router.patch(
            updateImage({ property: propertyId, image: image.id }).url,
            { action },
            { preserveScroll: true },
        );

    const onDrop = (e: DragEvent) => {
        e.preventDefault();
        setDragging(false);

        if (canEdit && e.dataTransfer.files.length > 0) {
            upload(e.dataTransfer.files);
        }
    };

    const dropProps = canEdit
        ? {
              onDragOver: (e: DragEvent) => {
                  if (e.dataTransfer.types.includes('Files')) {
                      e.preventDefault();
                      setDragging(true);
                  }
              },
              onDragLeave: () => setDragging(false),
              onDrop,
          }
        : {};

    return (
        <section
            aria-label="Photos"
            {...dropProps}
            className={cn(
                'overflow-hidden rounded-lg border bg-surface',
                dragging ? 'border-tide ring-2 ring-tide/30' : 'border-line',
            )}
        >
            {current ? (
                <div className="relative aspect-[16/9] bg-ink">
                    <img
                        src={current.url}
                        alt={`Photo ${index + 1} of ${images.length}`}
                        className="size-full object-contain"
                    />
                    {images.length > 1 && (
                        <>
                            <button
                                type="button"
                                aria-label="Previous photo"
                                onClick={() =>
                                    setSelectedId(
                                        images[
                                            (index - 1 + images.length) %
                                                images.length
                                        ].id,
                                    )
                                }
                                className="absolute top-1/2 left-3 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-surface/90 text-ink shadow-sm hover:bg-surface"
                            >
                                <ArrowLeft className="size-4" />
                            </button>
                            <button
                                type="button"
                                aria-label="Next photo"
                                onClick={() =>
                                    setSelectedId(
                                        images[(index + 1) % images.length].id,
                                    )
                                }
                                className="absolute top-1/2 right-3 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-surface/90 text-ink shadow-sm hover:bg-surface"
                            >
                                <ArrowRight className="size-4" />
                            </button>
                        </>
                    )}
                    <span className="absolute bottom-3 left-3 rounded-sm bg-ink/70 px-2 py-0.5 text-xs font-medium text-white tabular-nums">
                        {index === 0 ? 'Cover, ' : ''}
                        {index + 1} of {images.length}
                    </span>
                </div>
            ) : (
                <div
                    className={cn(
                        'flex aspect-[16/9] flex-col items-center justify-center gap-2 bg-surface-sunken px-6 text-center',
                        canEdit && 'cursor-pointer',
                    )}
                    onClick={() => canEdit && input.current?.click()}
                >
                    <Building2
                        className="size-9 text-ink-muted"
                        strokeWidth={1.5}
                        aria-hidden="true"
                    />
                    <p className="text-sm font-medium text-ink">
                        No photos yet
                    </p>
                    {canEdit && (
                        <p className="max-w-sm text-[13px] text-ink-muted">
                            Drop photos here or choose them from your device.
                            JPG, PNG or WebP, up to 10 MB each. Listings with
                            photos get more enquiries.
                        </p>
                    )}
                </div>
            )}

            {(images.length > 0 || canEdit) && (
                <div className="flex flex-col gap-3 p-3">
                    {images.length > 0 && (
                        <ol
                            className="flex gap-2 overflow-x-auto pb-1"
                            aria-label="All photos"
                        >
                            {images.map((img, i) => (
                                <li key={img.id} className="shrink-0">
                                    <button
                                        type="button"
                                        onClick={() => setSelectedId(img.id)}
                                        aria-label={`Show photo ${i + 1}`}
                                        aria-current={
                                            i === index ? 'true' : undefined
                                        }
                                        className={cn(
                                            'block h-16 w-24 overflow-hidden rounded-md border-2',
                                            i === index
                                                ? 'border-tide'
                                                : 'border-transparent opacity-80 hover:opacity-100',
                                        )}
                                    >
                                        <img
                                            src={img.thumbUrl}
                                            alt=""
                                            loading="lazy"
                                            className="size-full object-cover"
                                        />
                                    </button>
                                </li>
                            ))}
                        </ol>
                    )}

                    {canEdit && (
                        <div className="flex flex-wrap items-center gap-2">
                            <input
                                ref={input}
                                type="file"
                                multiple
                                accept={ACCEPT.join(',')}
                                className="sr-only"
                                aria-label="Choose photos"
                                onChange={(e) =>
                                    e.target.files && upload(e.target.files)
                                }
                            />
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={uploading !== null || room <= 0}
                                onClick={() => input.current?.click()}
                            >
                                <ImagePlus />
                                {uploading !== null
                                    ? `Uploading ${uploading}%`
                                    : 'Add photos'}
                            </Button>
                            {current && (
                                <>
                                    {index > 0 && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                act(current, 'cover')
                                            }
                                        >
                                            <Star />
                                            Make cover
                                        </Button>
                                    )}
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        disabled={index === 0}
                                        aria-label="Move this photo earlier"
                                        onClick={() => act(current, 'earlier')}
                                    >
                                        <ArrowLeft />
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        disabled={index === images.length - 1}
                                        aria-label="Move this photo later"
                                        onClick={() => act(current, 'later')}
                                    >
                                        <ArrowRight />
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        className="text-coral-ink"
                                        onClick={() => setRemoving(current)}
                                    >
                                        <Trash2 />
                                        Remove
                                    </Button>
                                </>
                            )}
                            <span className="ml-auto text-xs text-ink-muted tabular-nums">
                                {images.length} of {maxPhotos} photos
                            </span>
                        </div>
                    )}
                    {error && (
                        <p role="alert" className="text-sm text-coral-ink">
                            {error}
                        </p>
                    )}
                </div>
            )}

            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(o) => !o && setRemoving(null)}
                title="Remove this photo?"
                description="The photo is deleted from the listing and from storage."
                confirmLabel="Remove photo"
                onConfirm={() =>
                    removing &&
                    router.delete(
                        destroyImage({
                            property: propertyId,
                            image: removing.id,
                        }).url,
                        {
                            preserveScroll: true,
                            onSuccess: () => {
                                setRemoving(null);
                                setSelectedId(null);
                            },
                        },
                    )
                }
            />
        </section>
    );
}
