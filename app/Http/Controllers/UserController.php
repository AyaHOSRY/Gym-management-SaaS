<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['Owner', 'Admin']), 403);

        $users = User::with('roles')
            ->when($request->filled('role'), fn ($q) => $q->role($request->role))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['Owner', 'Admin']), 403);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role'     => ['required', 'string', 'in:Admin,Trainer,Member'],
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'password'  => Hash::make($data['password']),
            'tenant_id' => $request->user()->tenant_id,
        ]);

        $user->assignRole($data['role']);

        return back()->with('success', "{$user->name} has been added as a {$data['role']}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['Owner', 'Admin']), 403);

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
            'role'  => ['required', 'string', 'in:Admin,Trainer,Member'],
        ]);

        $user->update([
            'name'  => $data['name'],
            'email' => $data['email'],
        ]);

        if (! $user->hasRole('Owner')) {
            $user->syncRoles([$data['role']]);
        }

        return back()->with('success', "{$user->name} has been updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['Owner', 'Admin']), 403);
        abort_if($user->id === $request->user()->id, 403, 'You cannot delete yourself.');
        abort_if($user->hasRole('Owner'), 403, 'The gym owner account cannot be deleted.');

        $name = $user->name;
        $user->delete();

        return back()->with('success', "{$name} has been removed.");
    }
}
