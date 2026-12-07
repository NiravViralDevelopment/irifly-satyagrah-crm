<?php

namespace App\Http\Controllers\Properties;

use App\Actions\Properties\StorePropertyImages;
use App\Enums\PropertyActivityType;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Listing photos: upload, set the cover, reorder and remove. */
class PropertyImageController extends Controller
{
    public function store(Request $request, Property $property, StorePropertyImages $store): RedirectResponse
    {
        Gate::authorize('update', $property);
        $room = StorePropertyImages::MAX_PER_PROPERTY - $property->images()->count();

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.max(0, $room)],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'photos.max' => $room > 0
                ? "You can add {$room} more ".($room === 1 ? 'photo' : 'photos').' to this listing.'
                : 'This listing already has '.StorePropertyImages::MAX_PER_PROPERTY.' photos. Remove some to add more.',
            'photos.*.image' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.mimes' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.max' => 'Each photo must be 10 MB or smaller.',
            'photos.*.dimensions' => 'Photos can be at most 8000 pixels wide or tall.',
        ]);

        $photos = $request->file('photos');
        $saved = $store->handle($property, array_values(is_array($photos) ? $photos : array_filter([$photos])), $request->user());

        $this->toast($saved === 1 ? 'Photo added.' : "{$saved} photos added.");

        return back();
    }

    public function update(Request $request, Property $property, PropertyImage $image): RedirectResponse
    {
        Gate::authorize('update', $property);

        $data = $request->validate([
            'action' => ['required', Rule::in(['cover', 'earlier', 'later'])],
        ]);

        match ($data['action']) {
            'cover' => StorePropertyImages::makeCover($image),
            'earlier' => StorePropertyImages::move($image, -1),
            'later' => StorePropertyImages::move($image, 1),
            default => null,
        };

        if ($data['action'] === 'cover') {
            $this->toast('Cover photo changed.');
        }

        return back();
    }

    public function destroy(Request $request, Property $property, PropertyImage $image): RedirectResponse
    {
        Gate::authorize('update', $property);

        $image->deleteWithFiles();
        $property->log(PropertyActivityType::PhotoRemoved, $request->user());

        $this->toast('Photo removed.');

        return back();
    }
}
