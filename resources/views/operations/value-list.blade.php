<div class="operation-values">
    @foreach(($values ?? []) as $valueKey => $value)
        @php
            $labels = [
                'label' => 'Motif', 'amount' => 'Montant', 'applied_amount' => 'Montant appliqué à la dette',
                'currency' => 'Devise', 'customer_name' => 'Nom du client', 'customer_phone' => 'Téléphone du client',
                'total_amount' => 'Sous-total', 'discount' => 'Remise', 'paid_amount' => 'Déjà payé',
                'due_amount' => 'Reste dû', 'status' => 'État', 'expected_cdf' => 'Solde attendu CDF',
                'expected_usd' => 'Solde attendu USD', 'actual_cdf' => 'Montant compté CDF',
                'actual_usd' => 'Montant compté USD', 'opening_cdf' => 'Fond initial CDF',
                'opening_usd' => 'Fond initial USD', 'closed_cdf' => 'Montant clôturé CDF',
                'closed_usd' => 'Montant clôturé USD', 'closed_at' => 'Fermée le',
                'previous_register_id' => 'Numéro de la caisse précédente',
                'payment_cancelled' => 'Paiement annulé',
                'sale_paid_amount' => 'Total payé sur la vente', 'sale_due_amount' => 'Reste dû sur la vente',
            ];
            $states = ['paid' => 'Payée', 'credit' => 'À crédit', 'cancelled' => 'Annulée', 'open' => 'Ouverte', 'closed' => 'Fermée'];
            $key = (string)$valueKey;
            $title = $labels[$key] ?? ucfirst(str_replace('_', ' ', $key));
        @endphp
        @if(is_array($value))
            <section class="operation-value-group">
                <strong>{{ $title }}</strong>
                @include('operations.value-list', ['values' => $value])
            </section>
        @else
            <div class="operation-value"><span>{{ $title }}</span><strong>
                @if($value === true) Oui
                @elseif($value === false) Non
                @elseif($key === 'status') {{ $states[(string)$value] ?? $value }}
                @elseif($value === null || $value === '') —
                @elseif(is_numeric($value) && in_array($key, ['amount','applied_amount','total_amount','discount','paid_amount','due_amount','expected_cdf','expected_usd','actual_cdf','actual_usd','opening_cdf','opening_usd','closed_cdf','closed_usd']))
                    {{ number_format((float)$value, 2, ',', ' ') }}
                @else {{ $value }}
                @endif
            </strong></div>
        @endif
    @endforeach
</div>
