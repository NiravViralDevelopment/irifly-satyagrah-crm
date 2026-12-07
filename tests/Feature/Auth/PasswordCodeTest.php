<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\PasswordCodes;
use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_code_is_emailed_and_sets_a_new_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->post(route('password.code.send'), ['email' => 'owner@example.com'])
            ->assertRedirectToRoute('password.code.form', ['email' => 'owner@example.com']);

        $code = null;
        Notification::assertSentTo($user, PasswordResetCode::class, function (PasswordResetCode $n) use (&$code): bool {
            $code = $n->code;

            return true;
        });

        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $code);

        $this->post(route('password.code.reset'), [
            'email' => 'owner@example.com',
            'code' => $code,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseCount('password_codes', 0);
    }

    public function test_an_unknown_email_sends_nothing_but_says_the_same(): void
    {
        Notification::fake();

        $this->post(route('password.code.send'), ['email' => 'nobody@example.com'])
            ->assertRedirectToRoute('password.code.form', ['email' => 'nobody@example.com']);

        Notification::assertNothingSent();
    }

    public function test_a_wrong_code_is_refused(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'owner@example.com']);
        $this->post(route('password.code.send'), ['email' => 'owner@example.com']);

        $this->post(route('password.code.reset'), [
            'email' => 'owner@example.com',
            'code' => '000000',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_code_dies_after_too_many_guesses(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);
        app(PasswordCodes::class)->send('owner@example.com');

        $code = null;
        Notification::assertSentTo($user, PasswordResetCode::class, function (PasswordResetCode $n) use (&$code): bool {
            $code = $n->code;

            return true;
        });

        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < PasswordCodes::MAX_ATTEMPTS; $i++) {
            $this->assertFalse(app(PasswordCodes::class)->check('owner@example.com', $wrong));
        }

        $this->assertFalse(app(PasswordCodes::class)->check('owner@example.com', (string) $code));
    }

    public function test_an_expired_code_is_refused(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);
        app(PasswordCodes::class)->send('owner@example.com');

        $code = null;
        Notification::assertSentTo($user, PasswordResetCode::class, function (PasswordResetCode $n) use (&$code): bool {
            $code = $n->code;

            return true;
        });

        DB::table('password_codes')->update(['expires_at' => now()->subMinute()]);

        $this->assertFalse(app(PasswordCodes::class)->check('owner@example.com', (string) $code));
    }

    public function test_an_inactive_account_gets_no_code(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'off@example.com', 'is_active' => false]);

        app(PasswordCodes::class)->send('off@example.com');

        Notification::assertNothingSent();
    }
}
