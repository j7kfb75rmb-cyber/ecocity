<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->register($request->validated());
        $request->session()->regenerate();

        return redirect()->intended('/teams')->with('status', 'Регистрация прошла успешно. Добро пожаловать в EcoCity!');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->attempt(
            $request->validated('email'),
            $request->validated('password'),
            $request->boolean('remember'),
            $request->ip(),
        );
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Вы вышли из системы.');
    }
}