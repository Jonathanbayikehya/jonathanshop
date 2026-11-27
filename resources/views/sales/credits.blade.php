@extends('layouts.app')
@section('title', 'Dettes des clients · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div>
        <p class="eyebrow">PAIEMENTS CLIENTS</p>
        <h1>Ventes à crédit</h1>
        <p class="muted">Quand un client paie, entrez la somme reçue. Il peut payer une partie ou toute sa dette.</p>
    </div>
    <a class="button button-light" href="{{ route('sales.create') }}">Nouvelle vente</a>
</div>

@if(!$register)
    <div class="alert error">La caisse est fermée. <a href="{{ route('cash.index') }}">Ouvrez la caisse</a> avant de recevoir un paiement.</div>
@endif

<section class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>Client</th><th>Date</th><th>Total</th><th>Déjà payé</th><th>Reste à payer</th><th>Action</th></tr></thead>
        <tbody>
        @forelse($sales as $sale)
            <tr>
                <td><strong>{{ $sale->customer_name }}</strong><small class="block muted">{{ $sale->customer_phone }}</small></td>
                <td>{{ $sale->sold_at->format('d/m/Y') }}</td>
                <td>{{ number_format($sale->total_amount - $sale->discount, 2, ',', ' ') }} {{ $sale->currency }}</td>
                <td>{{ number_format($sale->paid_amount, 2, ',', ' ') }} {{ $sale->currency }}</td>
                <td><span class="badge badge-warn">{{ number_format($sale->due_amount, 2, ',', ' ') }} {{ $sale->currency }}</span></td>
                <td>
                    @if($register)
                        <details class="pay-debt-action">
                            <summary class="button button-primary button-small">Payer la dette</summary>
                            <form method="post" action="{{ route('credits.pay', $sale) }}" class="debt-payment-form">
                                @csrf
                                <p>Reste dû : <strong>{{ number_format($sale->due_amount, 2, ',', ' ') }} {{ $sale->currency }}</strong></p>
                                <label>Somme reçue aujourd’hui
                                    <input type="number" name="amount" min="0.01" step="0.01" placeholder="Exemple : 5 000" required>
                                </label>
                                <label>Devise reçue
                                    <select name="currency">
                                        <option value="{{ $sale->currency }}">{{ $sale->currency }}</option>
                                        <option value="{{ $sale->currency === 'CDF' ? 'USD' : 'CDF' }}">{{ $sale->currency === 'CDF' ? 'USD' : 'CDF' }}</option>
                                    </select>
                                </label>
                                <p class="muted">Un paiement partiel est accepté. L’argent reçu entre dans la caisse et le reste dû est recalculé.</p>
                                <button class="button button-primary">Enregistrer le paiement</button>
                            </form>
                        </details>
                    @else
                        <a class="button button-light button-small" href="{{ route('cash.index') }}">Ouvrir la caisse</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty-cell">Aucune dette client en cours.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $sales->links() }}
</section>
@endsection
