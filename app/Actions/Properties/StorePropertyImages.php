<?php

namespace App\Actions\Properties;

use App\Enums\PropertyActivityType;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves listing photos under companies/{company}/properties/{property}/ on the
 * configured disk (public locally, S3 in production), with random file names.
 */
final class StorePropertyImages
{
    public const MAX_PER_PROPERTY = 30;

    public static function disk(): string
    {
        return (string) config('filesystems.property_images', 'public');
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return int number of photos saved
     */
    public function handle(Property $property, array $files, User $by): int
    {
        $disk = self::disk();
        $folder = "companies/{$property->company_id}/properties/{$property->id}";
        $position = (int) ($property->images()->max('position') ?? -1) + 1;
        $saved = 0;

        foreach ($files as $file) {
            $name = (string) Str::uuid();
            $processed = ImageProcessor::process($file->getRealPath());

            if ($processed !== null) {
                $path = "{$folder}/{$name}.{$processed['extension']}";
                $thumb = "{$folder}/{$name}-thumb.{$processed['extension']}";
                Storage::disk($disk)->put($path, $processed['main'], 'public');
                Storage::disk($disk)->put($thumb, $processed['thumb'], 'public');
                $size = strlen($processed['main']);
                [$width, $height] = [$processed['width'], $processed['height']];
            } else {
                // GD unavailable: keep the validated original.
                $path = $file->storeAs($folder, $name.'.'.($file->guessExtension() ?? 'jpg'), ['disk' => $disk, 'visibility' => 'public']);
                $thumb = null;
                $size = (int) $file->getSize();
                [$width, $height] = array_pad(@getimagesize($file->getRealPath()) ?: [], 2, null);
            }

            $image = new PropertyImage;
            $image->company_id = $property->company_id;
            $image->property_id = $property->id;
            $image->forceFill([
                'disk' => $disk,
                'path' => $path,
                'thumb_path' => $thumb,
                'width' => $width,
                'height' => $height,
                'size' => $size,
                'position' => $position++,
                'created_by' => $by->id,
            ])->save();

            $saved++;
        }

        if ($saved > 0) {
            $property->log(PropertyActivityType::PhotosAdded, $by, null, ['count' => $saved]);
        }

        return $saved;
    }

    /** Put a photo first (the cover) and keep the others in order. */
    public static function makeCover(PropertyImage $image): void
    {
        self::reorder($image->property, $image->id, 0);
    }

    /** Move a photo one place earlier (-1) or later (+1). */
    public static function move(PropertyImage $image, int $step): void
    {
        $ids = array_values(array_map(intval(...), $image->property->images()->pluck('id')->all()));
        $index = array_search($image->id, $ids, true);

        if ($index !== false) {
            self::reorder($image->property, $image->id, max(0, min(count($ids) - 1, $index + $step)));
        }
    }

    private static function reorder(Property $property, int $imageId, int $to): void
    {
        $ids = array_values(array_filter($property->images()->pluck('id')->all(), fn (int $id): bool => $id !== $imageId));
        array_splice($ids, $to, 0, [$imageId]);

        foreach ($ids as $position => $id) {
            PropertyImage::query()->whereKey($id)->update(['position' => $position]);
        }
    }
}
