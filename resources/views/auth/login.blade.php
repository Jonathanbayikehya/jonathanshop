<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="{{ asset('css/app.css') }}"><link rel="manifest" href="{{ asset('manifest.webmanifest') }}"><link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}"><link rel="icon" href="{{ asset('icon-192.png') }}" type="image/png"><meta name="theme-color" content="#0f274d"><title>Connexion · Jonathan Shop</title></head>
<body class="login-page"><main class="login-card"><a href="/" aria-label="Jonathan Shop"><img class="login-brand-logo" src="{{ asset('images/logo-full.png') }}" alt="Jonathan Shop — accessoires téléphone et sandales"></a><h1>Bon retour</h1><p class="muted">Connectez-vous pour gérer votre boutique.</p>
    @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login.store') }}" class="stack">@csrf
        <label>Email ou téléphone<input type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus></label>
        <label>Mot de passe<input type="password" name="password" autocomplete="current-password" required></label>
        <label class="checkbox"><input type="checkbox" name="remember"> Garder ma session</label>
        <button class="button button-primary button-block">Se connecter</button>
    </form>
</main></body></html>
