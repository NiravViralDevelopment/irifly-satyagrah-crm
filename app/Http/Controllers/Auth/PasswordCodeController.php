<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\PasswordCodes;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resetting a forgotten password with a code sent by email: ask for the code
 * on one page, then type the code and the new password on the next.
 */
class PasswordCodeController extends Controller
{
    /** Step one: the email form. */
    public function request(): Response
    {
        return Inertia::render('auth/forgot-password');
    }

    /** Sends the code, then moves to step two. The answer never says whether the account exists. */
    public function send(Request $request, PasswordCodes $codes): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = mb_strtolower(trim($data['email']));

        $codes->send($email);

        return to_route('password.code.form', ['email' => $email])
            ->with('status', 'If that email has an Irifly account, the code is on its way.');
    }

    /** Step two: the code and the new password. */
    public function form(Request $request): Response
    {
        return Inertia::render('auth/reset-password-code', [
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /** Checks the code, sets the password, and signs the person in. */
    public function reset(Request $request, PasswordCodes $codes): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'code.digits' => 'The code is six digits.',
        ]);

        $user = $codes->reset(mb_strtolower(trim($data['email'])), $data['code'], $data['password']);

        if ($user === null) {
            throw ValidationException::withMessages([
                'code' => 'That code is wrong or has expired. Ask for a new one.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        $this->toast('Your new password is set.');

        return to_route('dashboard');
    }
}
