<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (!Auth::user()->isAdmin()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Доступ разрешён только администраторам.']);
            }

            $request->session()->regenerate();

            return $this->redirectAfterAdminLogin($request);
        }

        return back()->withErrors(['email' => 'Неверный email или пароль.'])->onlyInput('email');
    }

    /**
     * Не используем redirect()->intended() без проверки: в сессии может остаться URL вроде удалённого /home
     * или страница арендатора — тогда после входа админа получится 404 или чужой раздел.
     */
    private function redirectAfterAdminLogin(Request $request): RedirectResponse
    {
        $fallback = route('admin.dashboard');
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return redirect()->to($fallback);
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: '';
        if ($path === '' || $path === '/') {
            return redirect()->to($fallback);
        }

        if (! preg_match('#^/admin/.+#', $path)) {
            return redirect()->to($fallback);
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $urlHost = parse_url($intended, PHP_URL_HOST);
        if ($appHost && $urlHost && strcasecmp((string) $urlHost, (string) $appHost) !== 0) {
            return redirect()->to($fallback);
        }

        return redirect()->to($intended);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
