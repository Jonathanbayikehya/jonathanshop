@extends('layouts.app')
@section('title', 'Modifier une vente · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">VENTE #{{ str_pad($sale->id, 6, '0', STR_PAD_LEFT) }}</p><h1>Modifier une vente</h1>
        <p class="muted">Changez le prix, la quantité, la remise ou les coordonnées du client.</p></div>
    <a class="button button-light" href="{{ route('sales.index') }}">Retour aux ventes</a>
</div>
<div class="alert success">Entrez le prix final voulu pour chaque article. Le total se met à jour automatiquement.</div>

<form method="post" action="{{ route('sales.update', $sale) }}" class="panel stack" id="sale-edit-form" data-paid="{{ number_format($sale->paid_amount, 2, '.', '') }}" data-original-currency="{{ $sale->currency }}" data-rate="{{ number_format((float)$sale->exchange_rate ?: (float)\App\Models\Setting::current()->default_usd_to_cdf_rate, 4, '.', '') }}">
    @csrf @method('PUT')
    <section>
        <div class="panel-heading"><h2>Articles de la vente</h2></div>
        <label class="edit-currency-label">Devise de la vente
            <select id="edit-currency" name="currency" required>
                <option value="CDF" @selected(old('currency', $sale->currency) === 'CDF')>CDF</option>
                <option value="USD" @selected(old('currency', $sale->currency) === 'USD')>USD</option>
            </select>
            <small>Le paiement déjà reçu et les prix seront convertis au taux de {{ number_format((float)$sale->exchange_rate ?: (float)\App\Models\Setting::current()->default_usd_to_cdf_rate, 2, ',', ' ') }} CDF pour 1 USD.</small>
        </label>
        <div class="edit-sale-lines" id="edit-sale-lines">
            @foreach($editItems as $i => $item)
                <div class="edit-sale-line">
                    <label>Article
                        <select class="edit-product" name="items[{{ $i }}][product_id]" required>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" data-price="{{ number_format($product->sale_price, 2, '.', '') }}" data-currency="{{ $product->currency }}" @selected((int)($item['product_id'] ?? 0) === (int)$product->id)>{{ $product->name }} ({{ $product->currency }} · stock : {{ $product->stock_qty }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Quantité
                        <input class="edit-quantity" type="number" name="items[{{ $i }}][quantity]" min="1" max="10000" value="{{ $item['quantity'] ?? 1 }}" required>
                    </label>
                    <label><span class="edit-currency-label-text">Prix de vente par article ({{ old('currency', $sale->currency) }})</span>
                        <input class="edit-price" type="number" name="items[{{ $i }}][unit_price]" min="0.01" step="0.01" value="{{ $item['unit_price'] ?? '0.01' }}" required>
                    </label>
                    <div class="edit-line-total"><small>Total de cette ligne</small><strong class="line-total">{{ number_format((float)($item['quantity'] ?? 0) * (float)($item['unit_price'] ?? 0), 2, ',', ' ') }} {{ old('currency', $sale->currency) }}</strong></div>
                    <button type="button" class="button button-danger button-small remove-edit-line">Retirer</button>
                </div>
            @endforeach
        </div>
        <template id="edit-sale-line-template">
            <div class="edit-sale-line">
                <label>Article<select class="edit-product" name="items[__i__][product_id]" required>
                    @foreach($products as $product)<option value="{{ $product->id }}" data-price="{{ number_format($product->sale_price, 2, '.', '') }}" data-currency="{{ $product->currency }}">{{ $product->name }} ({{ $product->currency }} · stock : {{ $product->stock_qty }})</option>@endforeach
                </select></label>
                <label>Quantité<input class="edit-quantity" type="number" name="items[__i__][quantity]" min="1" max="10000" value="1" required></label>
                <label><span class="edit-currency-label-text">Prix de vente par article ({{ old('currency', $sale->currency) }})</span><input class="edit-price" type="number" name="items[__i__][unit_price]" min="0.01" step="0.01" value="0.01" required></label>
                <div class="edit-line-total"><small>Total de cette ligne</small><strong class="line-total">0 {{ old('currency', $sale->currency) }}</strong></div>
                <button type="button" class="button button-danger button-small remove-edit-line">Retirer</button>
            </div>
        </template>
        <button type="button" id="add-edit-line" class="button button-light">＋ Ajouter un article</button>
    </section>

    <div class="form-grid">
        <label>Nom du client<input id="edit-customer-name" name="customer_name" maxlength="160" value="{{ old('customer_name', $sale->customer_name) }}"></label>
        <label>Téléphone du client<input id="edit-customer-phone" name="customer_phone" maxlength="40" value="{{ old('customer_phone', $sale->customer_phone) }}"></label>
        <label><span id="edit-discount-label">Remise totale ({{ old('currency', $sale->currency) }})</span><input id="edit-discount" name="discount" type="number" min="0" step="0.01" value="{{ old('discount', number_format($sale->discount, 2, '.', '')) }}" required></label>
        <label><span id="edit-paid-label">Total payé par le client ({{ old('currency', $sale->currency) }})</span>
            <input id="edit-paid" name="paid_amount" type="number" min="0" step="0.01" value="{{ old('paid_amount', number_format($sale->paid_amount, 2, '.', '')) }}" required>
            <small>Pour ajouter un paiement, entrez le nouveau total. Exemple : 10 000 déjà payés + 5 000 reçus = 15 000.</small>
        </label>
    </div>

    <section class="edit-total-box">
        <div><span>Nouveau sous-total</span><strong id="edit-subtotal">0 {{ old('currency', $sale->currency) }}</strong></div>
        <div><span>Remise</span><strong id="edit-discount-display">0 {{ old('currency', $sale->currency) }}</strong></div>
        <div class="edit-total-final"><span>Nouveau total</span><strong id="edit-net-total">0 {{ old('currency', $sale->currency) }}</strong></div>
        <div><span id="edit-cash-difference-label">Argent à ajouter dans la caisse</span><strong id="edit-cash-difference">0 {{ old('currency', $sale->currency) }}</strong></div>
        <div><span id="edit-balance-label">Reste à payer après modification</span><strong id="edit-balance">0 {{ old('currency', $sale->currency) }}</strong></div>
        <p id="edit-payment-help" class="muted">Un paiement ajouté entre dans la caisse. Une somme payée en moins est remboursée depuis la caisse.</p>
    </section>

    <label>Pourquoi changez-vous cette vente ?
        <input name="reason" maxlength="500" minlength="3" value="{{ old('reason') }}" placeholder="Exemple : prix saisi par erreur" required>
    </label>
    <p id="sale-edit-error" class="inline-error" hidden></p>
    <p class="muted">En cas de changement de devise, la caisse rembourse le montant payé dans l’ancienne devise puis encaisse le nouveau montant. L’administrateur verra les anciennes et les nouvelles informations.</p>
    <div class="form-actions">
        <a class="button button-light" href="{{ route('sales.index') }}">Retour sans enregistrer</a>
        <button class="button button-primary button-large">Enregistrer les changements</button>
    </div>
</form>

<script>
(() => {
    const form = document.getElementById('sale-edit-form');
    const list = document.getElementById('edit-sale-lines');
    const template = document.getElementById('edit-sale-line-template').innerHTML;
    const currencySelect = document.getElementById('edit-currency');
    const originalCurrency = form.dataset.originalCurrency;
    const originalPaid = Number(form.dataset.paid);
    const rate = Number(form.dataset.rate);
    let currency = currencySelect.value;
    const paidInput = document.getElementById('edit-paid');
    const formatter = new Intl.NumberFormat('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let nextIndex = {{ $sale->items->count() }};

    const money = (value, unit = currency) => formatter.format(Math.max(0, value)) + ' ' + unit;
    const convert = (value, from, to) => {
        if (from === to) return Number(value) || 0;
        return from === 'USD' ? (Number(value) || 0) * rate : (Number(value) || 0) / rate;
    };
    const updateCurrencyLabels = () => {
        document.querySelectorAll('.edit-currency-label-text').forEach(label => label.textContent = 'Prix de vente par article (' + currency + ')');
        document.getElementById('edit-discount-label').textContent = 'Remise totale (' + currency + ')';
        document.getElementById('edit-paid-label').textContent = 'Total payé par le client (' + currency + ')';
    };
    const changeCurrency = nextCurrency => {
        if (nextCurrency === currency) return;
        list.querySelectorAll('.edit-price').forEach(input => input.value = convert(input.value, currency, nextCurrency).toFixed(2));
        const discount = document.getElementById('edit-discount');
        discount.value = convert(discount.value, currency, nextCurrency).toFixed(2);
        paidInput.value = convert(paidInput.value, currency, nextCurrency).toFixed(2);
        currency = nextCurrency;
        currencySelect.value = nextCurrency;
        updateCurrencyLabels();
    };
    const updateTotals = () => {
        let subtotal = 0;
        list.querySelectorAll('.edit-sale-line').forEach(line => {
            const quantity = Math.max(0, Number(line.querySelector('.edit-quantity').value) || 0);
            const price = Math.max(0, Number(line.querySelector('.edit-price').value) || 0);
            const lineTotal = quantity * price;
            subtotal += lineTotal;
            line.querySelector('.line-total').textContent = money(lineTotal);
        });
        const discount = Math.max(0, Number(document.getElementById('edit-discount').value) || 0);
        const net = Math.max(0, subtotal - discount);
        paidInput.max = net.toFixed(2);
        if (Number(paidInput.value || 0) > net) paidInput.value = net.toFixed(2);
        const newPaid = Math.min(Number(paidInput.value || 0), net);
        const due = Math.max(0, net - newPaid);
        const currencyChanged = currency !== originalCurrency;
        const cashDifference = newPaid - originalPaid;
        document.getElementById('edit-subtotal').textContent = money(subtotal);
        document.getElementById('edit-discount-display').textContent = money(discount);
        document.getElementById('edit-net-total').textContent = money(net);
        document.getElementById('edit-cash-difference-label').textContent = currencyChanged ? 'Conversion à faire dans la caisse' : (cashDifference > 0 ? 'Paiement ajouté à la caisse' : (cashDifference < 0 ? 'À rembourser au client' : 'Paiement ajouté ou remboursé'));
        document.getElementById('edit-cash-difference').textContent = currencyChanged
            ? money(originalPaid, originalCurrency) + ' → ' + money(newPaid, currency)
            : money(Math.abs(cashDifference));
        document.getElementById('edit-balance-label').textContent = 'Reste à payer après modification';
        document.getElementById('edit-balance').textContent = money(due);
        document.getElementById('edit-payment-help').textContent = currencyChanged
            ? 'La caisse remboursera ' + money(originalPaid, originalCurrency) + ' puis encaissera ' + money(newPaid, currency) + '. Le reste dû sera calculé en ' + currency + '.'
            : 'Un paiement ajouté entre dans la caisse. Une somme payée en moins est remboursée depuis la caisse.';
    };
    currencySelect.addEventListener('change', () => {
        changeCurrency(currencySelect.value);
        updateTotals();
    });

    document.getElementById('add-edit-line').addEventListener('click', () => {
        const holder = document.createElement('div');
        holder.innerHTML = template.replaceAll('__i__', nextIndex++).trim();
        const line = holder.firstElementChild;
        const select = line.querySelector('.edit-product');
        const matchingOption = [...select.options].find(option => option.dataset.currency === currency);
        if (matchingOption) select.value = matchingOption.value;
        line.querySelector('.edit-price').value = select.selectedOptions[0]?.dataset.price || '';
        list.append(line);
        updateTotals();
    });
    list.addEventListener('change', event => {
        if (event.target.matches('.edit-product')) {
            const productCurrency = event.target.selectedOptions[0]?.dataset.currency;
            if (productCurrency && productCurrency !== currency) changeCurrency(productCurrency);
            const price = event.target.selectedOptions[0]?.dataset.price;
            if (price) event.target.closest('.edit-sale-line').querySelector('.edit-price').value = price;
        }
        updateTotals();
    });
    list.addEventListener('input', updateTotals);
    list.addEventListener('click', event => {
        const button = event.target.closest('.remove-edit-line');
        if (!button) return;
        if (list.querySelectorAll('.edit-sale-line').length === 1) {
            const error = document.getElementById('sale-edit-error');
            error.textContent = 'Gardez au moins un article dans la vente.';
            error.hidden = false;
            return;
        }
        button.closest('.edit-sale-line').remove();
        updateTotals();
    });
    document.getElementById('edit-discount').addEventListener('input', updateTotals);
    paidInput.addEventListener('input', updateTotals);
    form.addEventListener('submit', event => {
        const name = document.getElementById('edit-customer-name');
        const phone = document.getElementById('edit-customer-phone');
        const total = [...list.querySelectorAll('.edit-sale-line')].reduce((sum, line) =>
            sum + Number(line.querySelector('.edit-quantity').value || 0) * Number(line.querySelector('.edit-price').value || 0), 0);
        const discount = Number(document.getElementById('edit-discount').value || 0);
        const error = document.getElementById('sale-edit-error');
        error.hidden = true;
        if ([...list.querySelectorAll('.edit-product')].some(select => select.selectedOptions[0]?.dataset.currency !== currency)) {
            event.preventDefault(); error.textContent = 'Tous les articles doivent utiliser la devise sélectionnée. Remplacez les autres articles ou gardez la devise actuelle.'; error.hidden = false; return;
        }
        if (list.querySelectorAll('.edit-sale-line').length === 0) {
            event.preventDefault(); error.textContent = 'Ajoutez au moins un article.'; error.hidden = false; return;
        }
        if (discount >= total) {
            event.preventDefault(); error.textContent = 'La remise doit être plus petite que le sous-total.'; error.hidden = false; return;
        }
        if (Number(paidInput.value || 0) > total - discount) {
            event.preventDefault(); error.textContent = 'Le total payé ne peut pas dépasser le nouveau total de la vente.'; error.hidden = false; return;
        }
        if (total - discount > Number(paidInput.value || 0) && (!name.value.trim() || !phone.value.trim())) {
            event.preventDefault(); error.textContent = 'Ajoutez le nom et le téléphone du client pour enregistrer le reste à payer.'; error.hidden = false;
        }
    });
    updateTotals();
})();
</script>
@endsection
