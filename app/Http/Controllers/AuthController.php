<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function showLogin()
    {
        return is_file(storage_path('app/installed.lock'))
            ? response()->view('auth.login')
            : redirect()->route('installer.index');
    }

    public function login(Request $request)
    {
        abort_unless(is_file(storage_path('app/installed.lock')), 404);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['role' => 'admin'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.overview'));
    }

    public function showForgotPassword()
    {
        return is_file(storage_path('app/installed.lock'))
            ? response()->view('auth.forgot-password')
            : redirect()->route('installer.index');
    }

    public function sendResetLink(Request $request)
    {
        abort_unless(is_file(storage_path('app/installed.lock')), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink($data, function ($user, string $token): string {
            if ($user->role === 'admin') {
                $user->sendPasswordResetNotification($token);
            }

            return Password::RESET_LINK_SENT;
        });

        return back()->with('status', 'Se a conta de administrador existir, enviaremos instruções para redefinir a senha.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        abort_unless(is_file(storage_path('app/installed.lock')), 404);

        return response()->view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        abort_unless(is_file(storage_path('app/installed.lock')), 404);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $adminExists = User::where('email', $data['email'])->where('role', 'admin')->exists();
        $status = $adminExists ? Password::reset($data, function ($user, string $password): void {
            if ($user->role !== 'admin') {
                return;
            }

            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        }) : Password::INVALID_TOKEN;

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Senha redefinida. Entre com sua nova senha.');
        }

        throw ValidationException::withMessages([
            'email' => 'O link de redefinição é inválido, expirou ou não pertence a uma conta de administrador.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
