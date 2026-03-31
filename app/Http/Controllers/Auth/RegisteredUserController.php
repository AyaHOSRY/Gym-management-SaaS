<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * Creates a new tenant for every registering user, seeds the default roles
     * under that tenant, and assigns the Owner role — all within one transaction.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        DB::transaction(function () use ($request, &$user) {
            // 1. Create user without a tenant yet.
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // 2. Create a tenant owned by this user.
            $tenant = Tenant::create([
                'name'     => $request->name."'s Gym",
                'owner_id' => $user->id,
            ]);

            // 3. Attach the user to the tenant.
            $user->update(['tenant_id' => $tenant->id]);

            // 4. Seed the four default roles scoped to this tenant.
            // Re-set team ID after RoleSeeder, because it resets it to null internally.
            (new RoleSeeder())->run($tenant->id);
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            // 5. Assign the Owner role to the registering user.
            $user->assignRole('Owner');

            // Reset team context — auth middleware will re-set it on the next request.
            app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
