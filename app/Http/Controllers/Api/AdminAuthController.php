<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    public function me(Request $request)
    {
        return response()->json([
            'authenticated' => Auth::check(),
            'user' => Auth::user()?->only(['id', 'name', 'email', 'role']),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        if (!Auth::attempt($credentials)) {
            ActivityLog::record('login_failed', "Gagal masuk dengan email: {$credentials['email']}");

            return response()->json([
                'message' => 'Email atau kata sandi admin salah.',
            ], 401);
        }

        $request->session()->regenerate();

        ActivityLog::record('login', 'Masuk ke Mode Admin');

        return response()->json([
            'authenticated' => true,
            'user' => Auth::user()->only(['id', 'name', 'email', 'role']),
        ]);
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLog::record('logout', 'Keluar dari Mode Admin');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['authenticated' => false]);
    }
}