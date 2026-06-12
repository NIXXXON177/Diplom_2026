<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    /**
     * Показать форму запроса восстановления пароля
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Отправить ссылку для восстановления пароля на email
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Проверяем, что пользователь существует и не является админом
        $user = User::where('email', $request->email)->first();

        if ($user && $user->isAdmin()) {
            return back()->withErrors([
                'email' => 'Восстановление пароля для администраторов недоступно. Обратитесь к системному администратору.',
            ])->onlyInput('email');
        }

        // Отправляем ссылку для восстановления пароля
        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Ссылка для восстановления пароля отправлена на вашу электронную почту.');
        }

        throw ValidationException::withMessages([
            'email' => [__($status)],
        ]);
    }

    /**
     * Показать форму сброса пароля
     */
    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Сбросить пароль пользователя
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        // Проверяем, что пользователь не является админом
        $user = User::where('email', $request->email)->first();
        if ($user && $user->isAdmin()) {
            return back()->withErrors([
                'email' => 'Восстановление пароля для администраторов недоступно.',
            ])->withInput($request->only('email'));
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->password = \Illuminate\Support\Facades\Hash::make($password);
                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Пароль успешно изменён. Теперь вы можете войти с новым паролем.');
        }

        return back()->withErrors([
            'email' => [__($status)],
        ])->withInput($request->only('email'));
    }
}
