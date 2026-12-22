<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $username = strtolower(trim($credentials['username']));
        $user = User::with('branch')
            ->whereRaw('LOWER(username) = ?', [$username])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        if (!$user->is_active) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Akun ini sedang dinonaktifkan. Hubungi Superadmin.']);
        }

        if (!$user->isSuperadmin()) {
            if (!$user->branch || !$user->branch->is_active) {
                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->withErrors(['username' => 'Cabang untuk akun ini tidak aktif atau belum ditetapkan.']);
            }
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:6'],
            'confirmPassword' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Password lama wajib diisi.',
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru minimal 6 karakter.',
            'confirmPassword.same' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $request->user();
        if (!Hash::check($data['currentPassword'], $user->password)) {
            return response()->json([
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => $data['newPassword'],
        ]);

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
        ]);
    }
}
