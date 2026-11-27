@php
    $currency = $snapshot['currency'] ?? 'CDF';
    $statusLabels = ['paid' => 'Payée', 'credit' => 'À crédit', 'cancelled' => 'Annulée'];
    $net = max(0, (float)($snapshot['total_amount'] ?? 0) - (float)($snapshot['discount'] ?? 0));
@endphp
<div class="receipt-snapshot">
    <h3>{{ $heading }}</h3>
    <div class="snapshot-customer">
        <span>Client</span>
        <strong>{{ ($snapshot['customer_name'] ?? null) ?: 'Vente sans crédit' }}</strong>
        @if(!empty($snapshot['customer_phone']))<small>{{ $snapshot['customer_phone'] }}</small>@endif
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Article</th><th>Quantité</th><th>Prix</th><th>Total</th></tr></thead>
            <tbody>
            @forelse(($snapshot['items'] ?? []) as $item)
                <tr>
                    <td>{{ $item['product_name'] ?? 'Article' }}</td>
                    <td>{{ number_format((float)($item['quantity'] ?? 0), 0, ',', ' ') }}</td>
                    <td>{{ number_format((float)($item['unit_price'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td>
                    <td>{{ number_format((float)($item['subtotal'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-cell">Aucun article dans ce reçu.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
                <tr><td colspan="3">Sous-total</td><td>{{ number_format((float)($snapshot['total_amount'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td></tr>
                <tr><td colspan="3">Remise</td><td>− {{ number_format((float)($snapshot['discount'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td></tr>
                <tr class="grand-total"><td colspan="3">Total à payer</td><td>{{ number_format($net, 2, ',', ' ') }} {{ $currency }}</td></tr>
                <tr><td colspan="3">Déjà payé</td><td>{{ number_format((float)($snapshot['paid_amount'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td></tr>
                <tr class="due-row"><td colspan="3">Reste dû</td><td>{{ number_format((float)($snapshot['due_amount'] ?? 0), 2, ',', ' ') }} {{ $currency }}</td></tr>
            </tfoot>
        </table>
    </div>
    <p class="snapshot-status">État : <strong>{{ $statusLabels[$snapshot['status'] ?? ''] ?? ($snapshot['status'] ?? '—') }}</strong></p>
</div>
