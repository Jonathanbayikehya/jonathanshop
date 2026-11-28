<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View { return view('users.index', ['users' => User::orderBy('name')->get()]); }

    public function account(Request $request): View
    {
        return view('users.account', ['user' => $request->user()]);
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40', 'unique:users,phone,'.$user->id],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:10', 'confirmed'],
        ], [
            'phone.unique' => 'Ce numéro est déjà utilisé par un autre compte.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 10 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);
        abort_if(blank($data['email']) && blank($data['phone']), 422, 'Saisissez au moins un e-mail ou un téléphone.');
        if (blank($data['password'] ?? null)) unset($data['password']);
        $user->update($data);

        return back()->with('success', 'Votre compte a été mis à jour.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'phone' => ['nullable', 'string', 'max:40', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email'], 'role' => ['required', 'in:admin,vendeur'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);
        abort_if(blank($data['email']) && blank($data['phone']), 422, 'Saisissez au moins un email ou un téléphone.');
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return back()->with('success', 'Compte créé. Communiquez le mot de passe au nouvel utilisateur.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()) && $request->input('role') !== 'admin', 422, 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40', 'unique:users,phone,'.$user->id],
            'email' => ['nullable', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'role' => ['required', 'in:admin,vendeur'],
            'password' => ['nullable', 'string', 'min:10', 'confirmed'],
        ], [
            'phone.unique' => 'Ce numéro est déjà utilisé par un autre compte.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'password.min' => 'Le nouveau mot de passe doit contenir au moins 10 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);
        abort_if(blank($data['email']) && blank($data['phone']), 422, 'Saisissez au moins un e-mail ou un téléphone.');
        if (blank($data['password'] ?? null)) unset($data['password']);
        $user->update($data);

        return back()->with('success', 'Compte utilisateur mis à jour.');
    }
}
