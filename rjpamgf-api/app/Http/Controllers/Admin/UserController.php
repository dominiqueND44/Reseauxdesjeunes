<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => 'redacteur', 'active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->validated($request));

        return redirect()->route('admin.users.index')->with('status', 'Compte créé.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if ($user->is($request->user())) {
            $data['role'] = 'admin';
            $data['active'] = true;
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', 'Compte mis à jour.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Vous ne pouvez pas supprimer votre propre compte.');
        $user->delete();

        return back()->with('status', 'Compte supprimé.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(config('rjpamgf.roles')))],
            'region_slug' => ['nullable', 'required_if:role,point_focal', Rule::in(array_keys(config('rjpamgf.regions')))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [
            'region_slug.required_if' => 'Choisissez la région du point focal.',
            'password.confirmed' => 'Les deux mots de passe ne correspondent pas.',
        ]);

        $data['active'] = $request->boolean('active');
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($data['role'] !== 'point_focal') {
            $data['region_slug'] = null;
        }

        return $data;
    }
}
