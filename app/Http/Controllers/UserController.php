<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with('roles')
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::where('is_active', true)
            ->orderBy('display_name')
            ->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/',
                'max:255',
                'unique:users,email',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ], [
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.regex' => 'Email must include a valid domain and extension, for example user@example.com.',
            'email.unique' => 'This email address is already registered.',
            'email.max' => 'Email address may not be greater than 255 characters.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $user->roles()->sync($validated['roles'] ?? []);

        // Send email verification notification to the new user.
        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('users.index')
            ->with(
                'success',
                'User created successfully. An email verification link has been sent to the user.'
            );
    }

    public function show(User $user): View
    {
        $user->load([
            'roles.permissions',
        ]);

        return view('users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $roles = Role::where('is_active', true)
            ->orderBy('display_name')
            ->get();

        $user->load('roles');

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ], [
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.regex' => 'Email must include a valid domain and extension, for example user@example.com.',
            'email.unique' => 'This email address is already registered.',
            'email.max' => 'Email address may not be greater than 255 characters.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (!empty($validated['password'])) {
            $user->update([
                'password' => $validated['password'],
            ]);
        }

        $user->roles()->sync($validated['roles'] ?? []);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (auth()->id() === $user->id) {
            return back()->with(
                'error',
                'You cannot delete your own account.'
            );
        }

        $user->roles()->detach();
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}