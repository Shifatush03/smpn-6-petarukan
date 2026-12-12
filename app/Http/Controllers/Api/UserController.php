<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(
            User::orderBy('name')->orderBy('id')->get(['id', 'name', 'email', 'role', 'created_at'])
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_EDITOR])],
            'password' => ['required', 'string', Password::min(10)->letters()->numbers()],
        ]);

        $user = new User(['name' => $validated['name'], 'email' => $validated['email'], 'password' => $validated['password']]);
        $user->forceFill(['role' => $validated['role']])->save();

        ActivityLog::record('user_create', "Membuat akun {$user->role}: {$user->email}");

        return response()->json($user->only(['id', 'name', 'email', 'role']), 201);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_EDITOR])],
            'password' => ['nullable', 'string', Password::min(10)->letters()->numbers()],
        ]);

        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN) {
            $this->ensureAnotherAdminExists($user);
        }

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        $credentialsChanged = $user->isDirty(['role']) || ! empty($validated['password']);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($credentialsChanged) {
            $user->forgetSessions($user->is(Auth::user()) ? $request->session()->getId() : null);
        }

        ActivityLog::record('user_update', "Mengubah akun: {$user->email}");

        return response()->json($user->only(['id', 'name', 'email', 'role']));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->isAdmin()) {
            $this->ensureAnotherAdminExists($user);
        }

        $user->forgetSessions();
        $email = $user->email;
        $user->delete();

        ActivityLog::record('user_delete', "Menghapus akun: {$email}");

        return response()->json(['deleted' => true]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers(), 'different:current_password'],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $validated['password']])->save();
        $user->forgetSessions($request->session()->getId());

        ActivityLog::record('password_change', 'Mengganti kata sandi sendiri');

        return response()->json(['updated' => true]);
    }

    private function ensureAnotherAdminExists(User $user): void
    {
        $otherAdmins = User::where('role', User::ROLE_ADMIN)->where('id', '!=', $user->id)->count();

        if ($otherAdmins === 0) {
            throw ValidationException::withMessages([
                'role' => 'Harus ada minimal satu akun Admin yang tersisa.',
            ]);
        }
    }
}
