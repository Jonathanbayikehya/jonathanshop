@extends('layouts.app')
@section('title', 'Nouvelle vente · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">VENTE</p>
        <h1>Nouvelle vente</h1>
        <p class="muted">Choisissez les articles, puis indiquez combien le client paie aujourd’hui.</p>
    </div>
    <a class="button button-light" href="{{ route('credits.index') }}">Voir les dettes des clients</a>
</div>

@if(!$cashRegister)
    <div class="alert error">La caisse est fermée. <a href="{{ route('cash.index') }}">Ouvrez la caisse</a> avant de recevoir un paiement.</div>
@endif

<form method="post" action="{{ route('sales.store') }}" id="pos-form" class="pos-layout">
    @csrf
    <input type="hidden" name="uuid" id="sale-uuid">
    <input type="hidden" name="offline_user_id" value="{{ auth()->id() }}">
    <section class="panel pos-products">
        <div class="panel-heading">
            <h2>1. Choisissez les articles</h2>
        </div>
        <div class="filter-row">
            <input id="product-search" placeholder="Chercher un article par son nom…" autocomplete="off">
            <label class="select-label">Devise
                <select id="currency" name="currency">
                    <option value="">Toutes (choix automatique)</option>
                    <option value="CDF">CDF</option>
                    <option value="USD">USD</option>
                </select>
            </label>
        </div>
        <div id="product-grid" class="product-grid">
            @forelse($products as $product)
                <button type="button" class="product-tile" data-id="{{ $product->id }}" data-name="{{ $product->name }}" data-info="{{ $product->name.' '.($product->categoryRecord?->name ?? $product->category).' '.$product->attribute_1.' '.$product->attribute_2 }}" data-price="{{ $product->sale_price }}" data-stock="{{ $product->stock_qty }}" data-currency="{{ $product->currency }}" @disabled(!$cashRegister)>
                    <strong>{{ $product->name }}</strong>
                    <span>{{ number_format($product->sale_price, 2, ',', ' ') }} {{ $product->currency }}</span>
                    <small>Stock disponible : {{ $product->stock_qty }}</small>
                </button>
            @empty
                <p class="empty-state">Aucun article en stock pour le moment.</p>
            @endforelse
        </div>
    </section>

    <section class="panel cart-panel">
        <div class="panel-heading">
            <h2>2. Vérifiez le panier</h2>
            <span class="badge" id="cart-count">0 article</span>
        </div>
        <div id="cart-empty" class="empty-state">Cliquez sur un article pour l’ajouter au panier.</div>
        <div class="table-wrap">
            <table id="cart-table" hidden>
                <thead><tr><th>Article</th><th>Quantité</th><th>Total</th><th></th></tr></thead>
                <tbody id="cart-lines"></tbody>
            </table>
        </div>

        <div class="stack checkout-fields">
            <label>Remise (si nécessaire)
                <input id="discount" name="discount" type="number" min="0" step="0.01" value="0">
            </label>
            <div class="total-row"><span>Total à payer</span><strong id="net-total">0 CDF</strong></div>

            <h2 class="checkout-step-title">3. Comment le client paie-t-il ?</h2>
            <label>Mode de paiement
                <select id="payment-mode" name="payment_mode">
                    <option value="cash">Il paie tout maintenant</option>
                    <option value="credit">Il paie une avance (le reste sera une dette)</option>
                </select>
            </label>
            <label id="amount-label">Montant reçu
                <input name="amount_paid" id="amount-paid" type="number" min="0" step="0.01" value="0" required>
            </label>
            <div id="change-box" class="change-box"><span>Monnaie à rendre</span><strong id="change-amount">0</strong></div>

            <div id="credit-fields" class="stack" hidden>
                <p class="credit-help">Notez le nom et le téléphone pour retrouver facilement cette dette.</p>
                <label>Nom du client
                    <input name="customer_name" maxlength="160" autocomplete="name">
                </label>
                <label>Téléphone du client
                    <input name="customer_phone" maxlength="40" placeholder="Ex. 099 000 0000" autocomplete="tel">
                </label>
                <p class="muted">L’avance sera ajoutée à la caisse. Le montant restant sera enregistré comme dette.</p>
            </div>

            <p id="pos-error" class="inline-error" hidden></p>
            <button class="button button-primary button-block button-large" type="submit" @disabled(!$cashRegister)>Enregistrer la vente</button>
        </div>
    </section>
</form>
<script>window.POS_USER_ID = {{ auth()->id() }};</script>
<script src="{{ asset('pos.js') }}" defer></script>
@endsection
