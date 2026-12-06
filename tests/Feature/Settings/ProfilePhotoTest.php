<?php

namespace Tests\Feature\Settings;

use App\Actions\StoreProfileImage;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    private Company $group;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(StoreProfileImage::disk());
        $this->group = Company::factory()->create();
        $this->owner = User::factory()->inCompany($this->group, UserRole::Owner)->create();
    }

    public function test_people_upload_change_and_remove_their_profile_photo(): void
    {
        $this->actingAs($this->owner)->post(route('profile.photo.update'), [
            'photo' => UploadedFile::fake()->image('me.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $first = $this->owner->fresh()->avatar_path;
        $this->assertNotNull($first);
        Storage::disk(StoreProfileImage::disk())->assertExists($first);
        $this->assertStringStartsWith("users/{$this->owner->id}/", $first);

        $this->actingAs($this->owner)->get(route('profile.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatar', fn (?string $url) => $url !== null && str_contains($url, $first))
                ->missing('auth.user.avatar_path'));

        // A new photo replaces the old file.
        $this->actingAs($this->owner)->post(route('profile.photo.update'), [
            'photo' => UploadedFile::fake()->image('new.png', 300, 300),
        ])->assertSessionHasNoErrors();
        Storage::disk(StoreProfileImage::disk())->assertMissing($first);

        $second = $this->owner->fresh()->avatar_path;
        $this->actingAs($this->owner)->delete(route('profile.photo.destroy'))->assertSessionHasNoErrors();
        $this->assertNull($this->owner->fresh()->avatar_path);
        Storage::disk(StoreProfileImage::disk())->assertMissing($second);
    }

    public function test_only_pictures_are_accepted(): void
    {
        $this->actingAs($this->owner)->post(route('profile.photo.update'), [
            'photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($this->owner)->post(route('profile.photo.update'), [
            'photo' => UploadedFile::fake()->image('huge.jpg', 1000, 1000)->size(6000),
        ])->assertSessionHasErrors('photo');

        $this->assertNull($this->owner->fresh()->avatar_path);
    }

    public function test_owners_set_the_group_logo_and_everyone_sees_it(): void
    {
        $agent = User::factory()->inCompany($this->group)->create();

        $this->actingAs($this->owner)->get(route('group.edit'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/group')->where('group.logo', null));

        $this->actingAs($this->owner)->post(route('group.logo.update'), [
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
        ])->assertSessionHasNoErrors();

        $path = $this->group->fresh()->logo_path;
        Storage::disk(StoreProfileImage::disk())->assertExists($path);

        $this->actingAs($agent)->get(route('leads.index'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.company.logo', fn (?string $url) => $url !== null && str_contains($url, $path)));

        $this->actingAs($agent)->get(route('group.edit'))->assertForbidden();
        $this->actingAs($agent)->post(route('group.logo.update'), [
            'logo' => UploadedFile::fake()->image('mine.png', 200, 200),
        ])->assertForbidden();
        $this->actingAs($agent)->delete(route('group.logo.destroy'))->assertForbidden();

        $this->actingAs($this->owner)->delete(route('group.logo.destroy'))->assertSessionHasNoErrors();
        $this->assertNull($this->group->fresh()->logo_path);
        Storage::disk(StoreProfileImage::disk())->assertMissing($path);
    }
}
