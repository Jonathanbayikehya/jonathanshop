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
        $data = $request->validate(['role' => ['required', 'in:admin,vendeur']]);
        $user->update($data);

        return back()->with('success', 'Rôle mis à jour.');
    }
}
