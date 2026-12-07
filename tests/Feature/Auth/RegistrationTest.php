<?php

namespace Tests\Feature\Auth;

use App\Enums\GroupStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());

        // Self sign-up is off unless Irifly switches it on in the console.
        Platform::set(['allow_signups' => 1]);
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_creates_a_company_with_the_user_as_owner()
    {
        $this->post(route('register.store'), [
            'name' => 'Asha Patel',
            'company_name' => 'Patel Properties',
            'email' => 'asha@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::query()->where('email', 'asha@example.com')->sole();
        $this->assertSame('Patel Properties', $user->company->name);
        $this->assertSame(UserRole::Owner, $user->role);

        // No free trial: once the email is verified, the new owner pays before using the CRM.
        $user->markEmailAsVerified();
        $this->assertSame(GroupStatus::Pending, $user->company->status);
        $this->actingAs($user)->get(route('leads.index'))->assertRedirect(route('subscription.index'));
        $this->actingAs($user)->get(route('subscription.index'))->assertOk();
    }
}
