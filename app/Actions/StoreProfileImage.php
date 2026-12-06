<?php

namespace App\Actions;

use App\Actions\Properties\StorePropertyImages;
use App\Support\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves a profile photo (square, 320 px) or a group logo (whole, up to 512 px)
 * on the same disk as listing photos, re-encoded without EXIF data, under a
 * random name. The picture it replaces is deleted.
 */
final class StoreProfileImage
{
    public const PHOTO_EDGE = 320;

    public const LOGO_EDGE = 512;

    public static function disk(): string
    {
        return StorePropertyImages::disk();
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::disk())->url($path) : null;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::disk())->delete($path);
        }
    }

    /** @return string the new path */
    public function handle(UploadedFile $file, string $folder, ?string $replaces, bool $square): string
    {
        $disk = self::disk();
        $name = (string) Str::uuid();
        $small = ImageProcessor::small($file->getRealPath(), $square ? self::PHOTO_EDGE : self::LOGO_EDGE, $square);

        if ($small !== null) {
            $path = "{$folder}/{$name}.{$small['extension']}";
            Storage::disk($disk)->put($path, $small['data'], 'public');
        } else {
            // GD unavailable: keep the validated original.
            $path = $file->storeAs($folder, $name.'.'.($file->guessExtension() ?? 'jpg'), ['disk' => $disk, 'visibility' => 'public']);
        }

        self::delete($replaces);

        return (string) $path;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(string $field): array
    {
        return [$field => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=64,min_height=64']];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $field): array
    {
        return [
            "{$field}.required" => 'Choose a picture to upload.',
            "{$field}.image" => 'Upload a JPG, PNG or WebP picture.',
            "{$field}.mimes" => 'Upload a JPG, PNG or WebP picture.',
            "{$field}.max" => 'The picture must be 5 MB or smaller.',
            "{$field}.dimensions" => 'The picture must be at least 64 pixels on each side.',
        ];
    }
}
