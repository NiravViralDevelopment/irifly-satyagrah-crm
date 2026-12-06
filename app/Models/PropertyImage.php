<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A listing photo. Stored re-encoded (no camera or GPS data) with a small copy for cards.
 *
 * @property int $id
 * @property int $company_id
 * @property int $property_id
 * @property string $disk
 * @property string $path
 * @property string|null $thumb_path
 * @property int|null $width
 * @property int|null $height
 * @property int $size
 * @property int $position
 */
class PropertyImage extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id', 'company_id', 'property_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'property_id' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk($this->disk)->url($this->thumb_path ?? $this->path);
    }

    /** Remove the files along with the record. */
    public function deleteWithFiles(): void
    {
        Storage::disk($this->disk)->delete(array_filter([$this->path, $this->thumb_path]));
        $this->delete();
    }
}
