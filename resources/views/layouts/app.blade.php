<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-user-id" content="{{ auth()->id() }}">
    <meta name="theme-color" content="#0f274d"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}"><link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}"><link rel="icon" href="{{ asset('icon-192.png') }}" type="image/png"><link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <title>@yield('title', 'Jonathan Shop')</title>
</head>
<body>
<header class="topbar"><button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="main-sidebar"><span></span><span></span><span></span></button><a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark brand-mark-light"><img src="{{ asset('images/logo-mark.png') }}" alt=""></span><span>{{ \App\Models\Setting::current()->shop_name }}</span></a>
    <div class="top-actions"><a class="operator-pill" href="{{ route('account.edit') }}" title="Gérer mon compte"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role === 'admin' ? 'Administrateur' : 'Opérateur' }}</small></a><form method="post" action="{{ route('logout') }}">@csrf<button class="button button-light" type="submit">Quitter</button></form></div>
</header>
<div class="shell"><aside class="sidebar" id="main-sidebar"><nav>
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Tableau de bord</a>
    <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Articles & stock</a>
    <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.create') ? 'active' : '' }}">Nouvelle vente</a>
    <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index') ? 'active' : '' }}">Historique des ventes</a>
    <a href="{{ route('credits.index') }}" class="{{ request()->routeIs('credits.*') ? 'active' : '' }}">Ventes à crédit</a>
    <a href="{{ route('cash.index') }}" class="{{ request()->routeIs('cash.*') ? 'active' : '' }}">Caisse</a>
    <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">Dépenses</a>
    <a href="{{ route('account.edit') }}" class="{{ request()->routeIs('account.*') ? 'active' : '' }}">Mon compte</a>
    @if(auth()->user()->role === 'admin')
        <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">Rapports</a>
        <a href="{{ route('sales.edits.index') }}" class="{{ request()->routeIs('sales.edits.*') ? 'active' : '' }}">Corrections de ventes</a>
        <a href="{{ route('operations.audit.index') }}" class="{{ request()->routeIs('operations.audit.*') ? 'active' : '' }}">Journal des opérations</a>
        <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">Paramètres</a>
        <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">Utilisateurs</a>
        <a href="{{ route('devices.index') }}" class="{{ request()->routeIs('devices.*') ? 'active' : '' }}">Appareils connectés</a>
    @endif
</nav><div class="sidebar-note"><img class="sidebar-logo" src="{{ asset('images/logo-full.png') }}" alt="Jonathan Shop — accessoires téléphone et sandales"><small>Gestion simple · CDF / USD</small></div></aside><button class="sidebar-backdrop" id="sidebar-backdrop" type="button" aria-label="Fermer le menu" tabindex="-1"></button>
<main class="content">
    @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
    @if(session('cash_auto_opened'))<div class="alert success">{{ session('cash_auto_opened') }}</div>@endif
    @if($errors->any())<div class="alert error" role="alert"><strong>Vérifiez ces informations :</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main></div>
<script src="{{ asset('app.js') }}" defer></script>
<script>if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('sw.js') }}'));</script>
</body></html>
