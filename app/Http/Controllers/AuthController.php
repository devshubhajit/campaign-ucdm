<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user instanceof User && $user->isCaaOfficer()) {
                return redirect()->route('caa-operations.index');
            }

            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Please enter your email or username.',
        ]);

        $login = trim($credentials['login']);
        $password = $credentials['password'];

        $user = User::query()
            ->where(function ($query) use ($login) {
                $query->where('allotted_userid', $login)
                    ->orWhere(function ($inner) use ($login) {
                        $inner->whereNotNull('email')
                            ->where('email', $login);
                    });
            })
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'The provided credentials are incorrect.']);
        }

        if ($user->status === 'inactive') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'This account is inactive. Please contact an administrator.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->isCaaOfficer()) {
            return redirect()->intended(route('caa-operations.index'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
