<?php

namespace App\Http\Controllers\Settings;

use App\Actions\StoreProfileImage;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Your profile photo, shown in the menu, on the team list and beside your work. */
class ProfilePhotoController extends Controller
{
    public function update(Request $request, StoreProfileImage $store): RedirectResponse
    {
        $request->validate(StoreProfileImage::rules('photo'), StoreProfileImage::messages('photo'));
        $user = $request->user();

        $user->forceFill([
            'avatar_path' => $store->handle($request->file('photo'), "users/{$user->id}", $user->avatar_path, square: true),
        ])->save();

        $this->toast('Profile photo updated.');

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        StoreProfileImage::delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        $this->toast('Profile photo removed.');

        return back();
    }
}
