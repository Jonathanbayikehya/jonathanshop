@extends('layouts.app')
@section('title', 'Paramètres · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Paramètres de la boutique</h1><p class="muted">Seul l’administrateur peut modifier ces paramètres financiers.</p></div></div>
<section class="panel settings-panel"><form method="post" action="{{ route('settings.update') }}" class="stack">@csrf @method('PUT')<label>Nom de la boutique<input name="shop_name" value="{{ old('shop_name',$settings->shop_name) }}" required></label><label>Taux de conversion USD → CDF<input name="default_usd_to_cdf_rate" type="number" min="0.01" step="0.01" value="{{ old('default_usd_to_cdf_rate',$settings->default_usd_to_cdf_rate) }}" required><small class="muted">1 USD équivaut à ce montant en CDF. Le nouveau taux s’applique aux prochaines opérations seulement.</small></label><label>Seuil d’alerte de stock par défaut<input name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold',$settings->low_stock_threshold) }}" required></label><button class="button button-primary">Enregistrer les paramètres</button></form></section>
@endsection
