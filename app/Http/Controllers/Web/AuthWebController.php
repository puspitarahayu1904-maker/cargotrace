<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthWebController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($d + ['active' => true], $r->boolean('remember'))) {
            $r->session()->regenerate();
            return redirect()->intended('/dashboard');
        }
        return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
    }

    public function showRegister() { return view('auth.register'); }

    /** Self-service sign-up. The role is NEVER read from the request: new accounts are always customers. */
    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'company' => 'nullable|string|max:150',
            'password' => 'required|string|min:8|max:100|confirmed',
        ]);

        $u = new User(['name' => $d['name'], 'email' => strtolower($d['email']), 'password' => $d['password'], 'company' => $d['company'] ?? null]);
        $u->role = 'customer';   // role/active are not mass-assignable
        $u->active = true;
        $u->save();

        AuditLog::record($u, 'user.registered', $u, ['email' => $u->email, 'role' => $u->role]);
        Notifier::to([$u->id], null, __('Welcome to CargoTrace! Your shipments will appear on this dashboard as soon as an operator creates them for your account.'));

        Auth::login($u);
        $r->session()->regenerate();

        return redirect()->route('dashboard')->with('ok', __('Account created. Welcome, :name!', ['name' => $u->name]));
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }
}
