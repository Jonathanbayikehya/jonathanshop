@extends('layouts.app')
@section('title', 'Dépenses · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">SORTIES DE CAISSE</p><h1>Dépenses</h1><p class="muted">Le montant disponible est affiché avant la dépense et vérifié avant l’enregistrement.</p></div></div>
@if($register)
<section class="panel">
    <h2>Solde actuel en caisse</h2>
    <div class="cash-balance-grid">
        <article><small>Solde disponible en CDF</small><strong id="available-cdf" data-balance="{{ $register->expected_cdf }}">{{ number_format($register->expected_cdf,2,',',' ') }} CDF</strong><small>Après cette dépense</small><b id="remaining-cdf">{{ number_format($register->expected_cdf,2,',',' ') }} CDF</b></article>
        <article><small>Solde disponible en USD</small><strong id="available-usd" data-balance="{{ $register->expected_usd }}">{{ number_format($register->expected_usd,2,',',' ') }} USD</strong><small>Après cette dépense</small><b id="remaining-usd">{{ number_format($register->expected_usd,2,',',' ') }} USD</b></article>
    </div>
    <h2>Enregistrer une dépense</h2>
    <form method="post" action="{{ route('expenses.store') }}" class="form-grid" id="expense-form">@csrf
        <label>Motif<input name="label" maxlength="180" placeholder="Transport, eau, unités…" required></label>
        <label>Montant<input name="amount" id="expense-amount" type="number" min="0.01" step="0.01" required></label>
        <label>Devise<select name="currency" id="expense-currency"><option>CDF</option><option>USD</option></select></label>
        <div class="form-actions"><button class="button button-primary">Enregistrer la dépense</button></div>
        <p id="expense-balance-error" class="inline-error form-span" hidden>Le solde disponible ne suffit pas pour cette dépense.</p>
    </form>
</section>
<script>
(() => {
    const amount = document.getElementById('expense-amount');
    const currency = document.getElementById('expense-currency');
    const fmt = new Intl.NumberFormat('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const balances = {CDF: Number(document.getElementById('available-cdf').dataset.balance), USD: Number(document.getElementById('available-usd').dataset.balance)};
    const update = () => {
        const code = currency.value, left = balances[code] - Number(amount.value || 0);
        document.getElementById('remaining-cdf').textContent = fmt.format(code === 'CDF' ? left : balances.CDF) + ' CDF';
        document.getElementById('remaining-usd').textContent = fmt.format(code === 'USD' ? left : balances.USD) + ' USD';
        document.getElementById('expense-balance-error').hidden = Number(amount.value || 0) <= balances[code];
        document.querySelector('#expense-form button[type="submit"], #expense-form button:not([type])').disabled = Number(amount.value || 0) > balances[code];
    };
    amount.addEventListener('input', update); currency.addEventListener('change', update); update();
})();
</script>
@else
<section class="panel"><div class="empty-state">Aucune caisse n’est ouverte. Ouvrez ou attendez l’ouverture automatique de la caisse pour enregistrer une dépense.<a href="{{ route('cash.index') }}" class="button button-primary">Voir la caisse</a></div></section>
@endif
<section class="panel"><h2>Historique</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Motif</th><th>Montant</th><th>Devise</th><th>Enregistrée par</th><th>Actions</th></tr></thead><tbody>
@forelse($expenses as $expense)
    @php($canEdit = !$expense->cancelled_at && $register && $register->id === $expense->cash_register_id && $expense->spent_at->isToday() && (auth()->user()->role === 'admin' || auth()->id() === $expense->user_id))
    <tr class="{{ $expense->cancelled_at ? 'expense-cancelled' : '' }}"><td>{{ $expense->spent_at->format('d/m/Y H:i') }}</td><td>{{ $expense->label }} @if($expense->cancelled_at)<span class="badge badge-warn">Annulée le {{ $expense->cancelled_at->format('d/m/Y H:i') }}</span>@endif</td><td>@if($expense->cancelled_at)<del>{{ number_format($expense->amount,2,',',' ') }}</del> <small class="muted">Non comptée</small>@else{{ number_format($expense->amount,2,',',' ') }}@endif</td><td>{{ $expense->currency }}</td><td>{{ $expense->user->name }}</td><td>
        @if($canEdit)
            <details><summary>Modifier</summary><form method="post" action="{{ route('expenses.update',$expense) }}" class="operation-edit-form">@csrf @method('PUT')
                <label>Motif<input name="label" maxlength="180" value="{{ $expense->label }}" required></label>
                <label>Montant ({{ $expense->currency }})<input name="amount" type="number" min="0.01" step="0.01" value="{{ number_format($expense->amount,2,'.','') }}" required></label>
                <label>Motif de la correction<input name="reason" maxlength="500" placeholder="Pourquoi corrigez-vous ?" required></label>
                <button class="button button-primary button-small">Enregistrer la correction</button>
            </form></details>
            <form method="post" action="{{ route('expenses.destroy',$expense) }}" class="operation-delete-form">@csrf @method('DELETE')
                <input name="reason" maxlength="500" placeholder="Motif de l’annulation" required>
                <button class="button button-danger button-small" onclick="return confirm('Annuler cette dépense ? L’action restera dans le journal administrateur.')">Annuler</button>
            </form>
        @elseif($expense->cancelled_at)<span class="muted">Annulation conservée au journal.</span>@else<span class="muted">Correction possible le jour même pendant la caisse ouverte.</span>@endif
    </td></tr>
@empty<tr><td colspan="6" class="empty-cell">Aucune dépense enregistrée.</td></tr>@endforelse</tbody></table></div>{{ $expenses->links() }}</section>
@endsection
