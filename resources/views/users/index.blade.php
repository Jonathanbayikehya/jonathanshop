@extends('layouts.app')
@section('title', 'Équipe · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Utilisateurs</h1><p class="muted">Créez des comptes, modifiez leurs coordonnées et gérez les accès financiers.</p></div></div>
<section class="panel"><h2>Ajouter un utilisateur</h2><form method="post" action="{{ route('users.store') }}" class="form-grid">@csrf<label>Nom complet<input name="name" required></label><label>Téléphone<input name="phone" type="tel"></label><label>Email<input name="email" type="email"></label><label>Rôle<select name="role"><option value="vendeur">Vendeur / Caissier</option><option value="admin">Administrateur</option></select></label><label>Mot de passe (10 caractères minimum)<input type="password" name="password" minlength="10" required></label><label>Confirmer le mot de passe<input type="password" name="password_confirmation" minlength="10" required></label><div class="form-actions"><button class="button button-primary">Créer le compte</button></div></form></section>
<section class="panel"><h2>Comptes existants</h2><div class="table-wrap"><table><thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Rôle</th><th>Gestion</th></tr></thead><tbody>
@foreach($users as $user)
<tr>
    <td>{{ $user->name }}</td><td>{{ $user->phone ?? '—' }}</td><td>{{ $user->email ?? '—' }}</td>
    <td><span class="badge {{ $user->role==='admin'?'badge-good':'badge-muted' }}">{{ $user->role==='admin'?'Administrateur':'Vendeur' }}</span></td>
    <td><details class="actions-menu"><summary>Modifier le compte</summary><div class="details-box user-edit-box">
        <form method="post" action="{{ route('users.update',$user) }}" class="compact-form">@csrf @method('PUT')
            <label>Nom complet<input name="name" value="{{ $user->name }}" maxlength="160" required></label>
            <label>Téléphone<input name="phone" type="tel" value="{{ $user->phone }}" maxlength="40"></label>
            <label>E-mail<input name="email" type="email" value="{{ $user->email }}" maxlength="190"></label>
            @if($user->is(auth()->user()))<input type="hidden" name="role" value="admin"><small>Votre rôle administrateur ne peut pas être retiré depuis votre propre compte.</small>
            @else<label>Rôle<select name="role"><option value="vendeur" @selected($user->role==='vendeur')>Vendeur / Caissier</option><option value="admin" @selected($user->role==='admin')>Administrateur</option></select></label>@endif
            <label>Nouveau mot de passe <small>(facultatif, 10 caractères minimum)</small><input type="password" name="password" minlength="10" autocomplete="new-password"></label>
            <label>Confirmer le nouveau mot de passe<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password"></label>
            <button class="button button-primary button-small">Enregistrer le compte</button>
        </form>
    </div></details></td>
</tr>
@endforeach
</tbody></table></div></section>
@endsection
