<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\ValidationException;

/** Irifly's own platform admins. */
class AdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/admins', [
            'admins' => User::query()->where('is_super_admin', true)->orderBy('name')->get()
                ->map(fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'isActive' => (bool) $u->is_active,
                    'isYou' => $u->is($request->user()),
                    'lastLoginAt' => $u->last_login_at?->toIso8601String(),
                ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], ['email.unique' => 'Someone already uses this email in Irifly.']);

        $admin = new User;
        $admin->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_super_admin' => true,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        Audit::log('admin.added', "Platform admin {$admin->email} added");
        $this->toast("{$admin->name} can now sign in to the platform admin area.");

        return back();
    }

    public function toggle(Request $request, User $admin): RedirectResponse
    {
        abort_unless($admin->isSuperAdmin(), 404);
        if ($admin->is($request->user())) {
            throw ValidationException::withMessages(['admin' => 'You cannot turn yourself off. Ask another platform admin.']);
        }

        $admin->forceFill(['is_active' => ! $admin->is_active])->save();
        Audit::log('admin.toggled', "Platform admin {$admin->email} turned ".($admin->is_active ? 'on' : 'off'));
        $this->toast("{$admin->name} turned ".($admin->is_active ? 'on' : 'off').'.');

        return back();
    }
}
