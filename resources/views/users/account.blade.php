@extends('layouts.app')
@section('title', 'Mon compte · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">MON ESPACE</p><h1>Gérer mon compte</h1><p class="muted">Modifiez votre nom, vos coordonnées ou votre mot de passe.</p></div></div>
<section class="panel settings-panel">
    <form method="post" action="{{ route('account.update') }}" class="stack">
        @csrf @method('PUT')
        <div class="form-grid">
            <label>Nom complet<input name="name" value="{{ old('name', $user->name) }}" maxlength="160" required></label>
            <label>Téléphone<input name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="40"></label>
            <label>E-mail<input name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="190"></label>
        </div>
        <p class="muted">Saisissez au moins un e-mail ou un numéro de téléphone.</p>
        <div class="form-grid">
            <label>Nouveau mot de passe <small>(laissez vide pour le garder)</small><input name="password" type="password" minlength="10" autocomplete="new-password"></label>
            <label>Confirmer le nouveau mot de passe<input name="password_confirmation" type="password" minlength="10" autocomplete="new-password"></label>
        </div>
        <div class="form-actions"><button class="button button-primary">Enregistrer mon compte</button></div>
    </form>
</section>
@endsection
