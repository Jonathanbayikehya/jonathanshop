@extends('layouts.app')
@section('title', 'Historique des ventes · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">VENTES ENREGISTRÉES</p><h1>Historique des ventes</h1><p class="muted">Vous pouvez corriger vos ventes. Chaque correction est conservée pour l’administrateur.</p></div>
    <a class="button button-primary" href="{{ route('sales.create') }}">Nouvelle vente</a>
</div>
<section class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>Date</th><th>Client</th><th>Articles vendus</th><th>Vendeur</th><th>Total</th><th>Payé</th><th>Reste dû</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($sales as $sale)
            <tr>
                <td>{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                <td>{{ $sale->customer_name ?: 'Client comptant' }} @if($sale->status === 'cancelled')<span class="badge badge-warn">Annulée</span>@endif</td>
                <td>
                    <ul class="sale-history-items">
                        @forelse($sale->items as $item)
                            <li>
                                <span><strong>{{ $item->product_name }}</strong><small>{{ $item->quantity }} × {{ number_format($item->unit_price, 2, ',', ' ') }} {{ $sale->currency }}</small></span>
                                <b>{{ number_format($item->subtotal, 2, ',', ' ') }} {{ $sale->currency }}</b>
                            </li>
                        @empty
                            <li class="muted">Aucun article</li>
                        @endforelse
                    </ul>
                </td>
                <td>{{ $sale->user->name }}</td>
                <td>{{ number_format($sale->total_amount - $sale->discount, 2, ',', ' ') }} {{ $sale->currency }}</td>
                <td>{{ number_format($sale->paid_amount, 2, ',', ' ') }} {{ $sale->currency }}</td>
                <td>{{ number_format($sale->due_amount, 2, ',', ' ') }} {{ $sale->currency }}</td>
                <td class="button-row">
                    <a class="button button-light button-small" href="{{ route('sales.receipt', $sale) }}">Reçu</a>
                    @if($sale->status !== 'cancelled')
                        <a class="button button-primary button-small" href="{{ route('sales.edit', $sale) }}">Modifier</a>
                        <form method="post" action="{{ route('sales.cancel', $sale) }}" class="operation-delete-form">@csrf
                            <input name="reason" maxlength="500" placeholder="Motif de l’annulation" required>
                            <button class="button button-danger button-small" onclick="return confirm('Annuler cette vente ? Le stock sera remis et tout montant encaissé sera remboursé.')">Annuler</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty-cell">Aucune vente enregistrée.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $sales->links() }}
</section>
@endsection
