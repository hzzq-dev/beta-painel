<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $u = Auth::user();
            return redirect()->route(($u && ! $u->canAccessCommercial() && $u->canAccessPlanning()) ? 'portal.planning.index' : 'portal.orders.index');
        }

        return view('portal.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe sua senha.',
        ]);

        if (Auth::attempt([...$credentials, 'is_active' => true], false)) {
            $request->session()->regenerate();

            $u = Auth::user();
            $defaultRoute = ($u && ! $u->canAccessCommercial() && $u->canAccessPlanning()) ? route('portal.planning.index') : route('portal.orders.index');
            return redirect()->intended($defaultRoute);
        }

        return back()
            ->withErrors(['email' => 'E-mail ou senha inválidos, ou usuário inativo.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
