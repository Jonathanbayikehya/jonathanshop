@extends('layouts.app')
@section('title', 'Caisse · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">SUIVI FINANCIER</p><h1>Caisse</h1><p class="muted">Chaque entrée et sortie est datée, associée à un caissier et conservée dans sa devise réelle.</p></div>@if(auth()->user()->role === 'admin')<a class="button button-light" href="{{ route('reports.index') }}">Voir le rapport détaillé</a>@endif</div>

@if($register)
<section class="panel">
    <div class="panel-heading"><div><span class="badge badge-good">SESSION OUVERTE</span><h2 class="mt-2">Ouverte le {{ $register->opened_at->format('d/m/Y à H:i') }}</h2></div><span>Par {{ $register->user->name }}</span></div>
    <div class="cash-balance-grid">
        <article><small>Fond initial · CDF</small><strong>{{ number_format($register->opening_cdf,2,',',' ') }}</strong><small>Solde restant · CDF</small><b>{{ number_format($register->expected_cdf,2,',',' ') }}</b></article>
        <article><small>Fond initial · USD</small><strong>{{ number_format($register->opening_usd,2,',',' ') }}</strong><small>Solde restant · USD</small><b>{{ number_format($register->expected_usd,2,',',' ') }}</b></article>
    </div>
    <form method="post" action="{{ route('cash.close',$register) }}" class="form-grid close-form">@csrf
        <h3 class="form-span">Clôture de caisse · indiquez les montants réellement comptés</h3>
        <label>Compté en CDF<input name="actual_cdf" type="number" min="0" step="0.01" required></label>
        <label>Compté en USD<input name="actual_usd" type="number" min="0" step="0.01" required></label>
        <div class="form-actions"><button class="button button-primary">Clôturer la caisse</button></div>
    </form>
    <p class="privacy-note">Le vendeur qui a la caisse ouverte peut aussi la clôturer. Le système recalcule le solde attendu à partir du journal de mouvements avant d’enregistrer l’écart.</p>
</section>
<section class="panel"><h2>Ajouter une recette externe</h2><p class="muted">À utiliser pour un apport de fonds ou une entrée qui ne provient ni d’une vente ni d’un règlement client.</p>
    <form method="post" action="{{ route('cash.income') }}" class="form-grid">@csrf
        <label>Motif<input name="label" maxlength="180" placeholder="Apport de caisse, autre entrée…" required></label>
        <label>Montant<input name="amount" type="number" min="0.01" step="0.01" required></label>
        <label>Devise<select name="currency"><option>CDF</option><option>USD</option></select></label>
        <div class="form-actions"><button class="button button-primary">Ajouter la recette</button></div>
    </form>
</section>
@else
<section class="panel"><h2>Ouvrir une nouvelle caisse</h2><p class="muted">Saisissez le fond physique présent dans le tiroir au début de la session.</p>
    <form method="post" action="{{ route('cash.open') }}" class="form-grid">@csrf
        <label>Fond initial CDF<input name="opening_cdf" type="number" min="0" step="0.01" value="0" required></label>
        <label>Fond initial USD<input name="opening_usd" type="number" min="0" step="0.01" value="0" required></label>
        <div class="form-actions"><button class="button button-primary">Ouvrir la caisse</button></div>
    </form>
</section>
@endif

@if($ledgerRegister)
<section class="panel"><div class="panel-heading"><h2>Journal de caisse · session #{{ $ledgerRegister->id }}</h2><span class="badge {{ $ledgerRegister->status==='open'?'badge-good':'badge-muted' }}">{{ $ledgerRegister->status==='open'?'En cours':'Clôturée' }}</span></div>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Détail</th><th>Caissier</th><th>Montant</th><th>Équivalent CDF</th><th>Actions</th></tr></thead><tbody>
    @forelse($movements as $movement)
        @php($typeLabels=['opening'=>'Fond initial','sale'=>'Recette de vente','debt_payment'=>'Règlement dette','income'=>'Autre recette','expense'=>'Dépense','refund'=>'Remboursement après correction','adjustment'=>'Correction caisse'])
        @php($canEditMovement = $ledgerRegister->status === 'open' && $movement->type === 'income' && $movement->source_type === 'manual_income' && !$movement->voided_at && $movement->created_at->isToday() && (auth()->user()->role === 'admin' || auth()->id() === $movement->user_id))
        @php($canCancelDebtPayment = $ledgerRegister->status === 'open' && $movement->type === 'debt_payment' && !$movement->voided_at && $movement->created_at->isToday() && (auth()->user()->role === 'admin' || auth()->id() === $movement->user_id))
        <tr><td>{{ $movement->created_at->format('d/m/Y H:i') }}</td><td><span class="badge {{ $movement->direction==='in'?'badge-good':'badge-warn' }}">{{ $typeLabels[$movement->type] ?? $movement->type }}{{ $movement->voided_at?' · annulée':'' }}</span></td><td>{{ $movement->label }}</td><td>{{ $movement->user->name }}</td><td class="{{ $movement->direction==='in'?'text-in':'text-out' }}">{{ $movement->direction==='in'?'+':'−' }} {{ number_format($movement->amount,2,',',' ') }} {{ $movement->currency }}</td><td>{{ number_format($movement->cdf_equivalent,2,',',' ') }} CDF</td><td>
        @if($canEditMovement)<details><summary>Modifier</summary><form method="post" action="{{ route('cash.income.update',$movement) }}" class="operation-edit-form">@csrf @method('PUT')<label>Motif<input name="label" maxlength="180" value="{{ $movement->label }}" required></label><label>Montant ({{ $movement->currency }})<input name="amount" type="number" min="0.01" step="0.01" value="{{ number_format($movement->amount,2,'.','') }}" required></label><label>Motif de la correction<input name="reason" maxlength="500" placeholder="Pourquoi corrigez-vous ?" required></label><button class="button button-primary button-small">Enregistrer</button></form></details><form method="post" action="{{ route('cash.income.delete',$movement) }}" class="operation-delete-form">@csrf @method('DELETE')<input name="reason" maxlength="500" placeholder="Motif de l’annulation" required><button class="button button-danger button-small" onclick="return confirm('Annuler cette recette ? L’action restera dans le journal administrateur.')">Annuler</button></form>@elseif($canCancelDebtPayment)<form method="post" action="{{ route('cash.debt-payment.delete',$movement) }}" class="operation-delete-form">@csrf @method('DELETE')<input name="reason" maxlength="500" placeholder="Motif de l’annulation" required><button class="button button-danger button-small" onclick="return confirm('Annuler ce règlement et rétablir la dette du client ?')">Annuler le règlement</button></form>@else<span class="muted">—</span>@endif
        </td></tr>
    @empty<tr><td colspan="7" class="empty-cell">Aucun mouvement enregistré pour cette session.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endif

<section class="panel"><div class="panel-heading"><h2>Historique des sessions</h2></div><div class="table-wrap"><table><thead><tr><th>Ouverture</th><th>Fermeture</th><th>Ouverte par</th><th>Solde attendu CDF</th><th>Compté CDF</th><th>Solde attendu USD</th><th>Compté USD</th><th>État</th><th>Action admin</th></tr></thead><tbody>
@forelse($history as $item)<tr><td>{{ $item->opened_at->format('d/m/Y H:i') }}</td><td>{{ $item->closed_at?->format('d/m/Y H:i') ?? '—' }}</td><td>{{ $item->user->name }}</td><td>{{ number_format($item->expected_cdf,2,',',' ') }}</td><td>{{ $item->actual_cdf===null?'—':number_format($item->actual_cdf,2,',',' ') }}</td><td>{{ number_format($item->expected_usd,2,',',' ') }}</td><td>{{ $item->actual_usd===null?'—':number_format($item->actual_usd,2,',',' ') }}</td><td><span class="badge {{ $item->status==='open'?'badge-good':'badge-muted' }}">{{ $item->status==='open'?'Ouverte':'Clôturée' }}</span></td><td>@if(auth()->user()->role === 'admin' && $item->status === 'closed' && $item->closed_at?->isToday())<form method="post" action="{{ route('cash.reopen',$item) }}" class="operation-delete-form">@csrf @method('PUT')<input name="reason" maxlength="500" placeholder="Motif de réouverture" required><button class="button button-primary button-small" onclick="return confirm('Annuler la clôture et rouvrir la caisse ?')">Annuler clôture</button></form>@else<span class="muted">—</span>@endif</td></tr>@empty<tr><td colspan="9" class="empty-cell">Aucune session de caisse.</td></tr>@endforelse
</tbody></table></div>{{ $history->links() }}</section>
@endsection
