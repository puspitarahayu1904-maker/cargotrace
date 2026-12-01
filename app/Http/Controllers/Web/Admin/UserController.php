<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ROLES = ['admin', 'operator', 'customer'];

    public function index()
    {
        return view('admin.users.index', [
            'users' => User::orderBy('role')->orderBy('name')->paginate(15),
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(self::ROLES)],
            'company' => 'nullable|string|max:150',
        ]);
        $u = new User(collect($d)->only(['name', 'email', 'password', 'company'])->all());
        $u->role = $d['role'];      // role/active are not mass-assignable
        $u->active = true;
        $u->save();

        AuditLog::record($r->user(), 'user.created', $u, ['email' => $u->email, 'role' => $u->role]);
        return back()->with('ok', __('User created.'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['u' => $user, 'roles' => self::ROLES]);
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => ['required', Rule::in(self::ROLES)],
            'company' => 'nullable|string|max:150',
        ]);
        $active = $r->boolean('active');

        if ($user->id === $r->user()->id && ($d['role'] !== 'admin' || ! $active)) {
            return back()->withErrors(['role' => __('You cannot demote or deactivate your own account.')]);
        }

        $user->fill(collect($d)->only(['name', 'email', 'company'])->all());
        if (! empty($d['password'])) $user->password = $d['password'];   // hashed by the model cast
        $user->role = $d['role'];
        $user->active = $active;
        $user->save();

        AuditLog::record($r->user(), 'user.updated', $user, ['role' => $user->role, 'active' => $user->active]);
        return redirect()->route('admin.users.index')->with('ok', __('User updated.'));
    }
}
