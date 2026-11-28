@extends('layouts.app')
@section('title', 'Rapports · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">ANALYSE COMMERCIALE</p><h1>Rapports</h1><p class="muted">Ventes, recettes, dépenses et caisse converties en CDF selon le taux de chaque opération.</p></div>
</div>
<section class="panel">
    <form method="get" class="filter-row report-filters">
        <label>Du<input type="date" name="from" value="{{ $from->toDateString() }}"></label>
        <label>Au<input type="date" name="to" value="{{ $to->toDateString() }}"></label>
        <button class="button button-primary">Afficher le rapport</button>
    </form>
</section>
<div class="stat-grid report-stats">
    <article class="stat-card"><span>Ventes nettes · {{ $salesCount }} vente(s)</span><strong>{{ number_format($salesCdf,0,',',' ') }} <small>CDF</small></strong><small>Total des ventes après remises, crédits compris.</small></article>
    <article class="stat-card"><span>Recettes des ventes encaissées</span><strong>{{ number_format($salesCollectedCdf,0,',',' ') }} <small>CDF</small></strong><small>Montants reçus au moment de la vente.</small></article>
    <article class="stat-card"><span>Règlements de dettes reçus</span><strong>{{ number_format($debtReceiptsCdf,0,',',' ') }} <small>CDF</small></strong><small>Crédités à la caisse à la date du paiement.</small></article>
    <article class="stat-card"><span>Autres recettes</span><strong>{{ number_format($externalIncomeCdf,0,',',' ') }} <small>CDF</small></strong><small>Apports et autres entrées de caisse.</small></article>
    <article class="stat-card"><span>Dépenses nettes</span><strong>{{ number_format($expensesCdf,0,',',' ') }} <small>CDF</small></strong><small>Dépenses non annulées; les annulations sont déduites.</small></article>
    <article class="stat-card"><span>Remboursements après correction</span><strong>{{ number_format($refundsCdf,0,',',' ') }} <small>CDF</small></strong><small>Somme retirée de la caisse.</small></article>
    <article class="stat-card"><span>Flux net de caisse</span><strong>{{ number_format($cashFlowCdf,0,',',' ') }} <small>CDF</small></strong><small>Recettes − dépenses − remboursements, corrections comprises.</small></article>
    <article class="stat-card"><span>Solde client encore dû</span><strong>{{ number_format($dueCdf,0,',',' ') }} <small>CDF</small></strong><small>Dette liée aux ventes de la période.</small></article>
    @if(auth()->user()->role==='admin')<article class="stat-card"><span>Bénéfice net estimé</span><strong>{{ number_format($profitCdf,0,',',' ') }} <small>CDF</small></strong><small>Marge des articles vendus moins les dépenses.</small></article>@endif
</div>
<div class="panel-grid">
    <section class="panel"><div class="panel-heading"><h2>Meilleures ventes</h2><span class="muted">Quantités sur la période</span></div>
        @forelse($bestSellers as $item)<div class="rank-row"><span class="rank-badge">{{ $loop->iteration }}</span><span>{{ $item->product_name }}</span><strong>{{ $item->sold_qty }}</strong></div>@empty<div class="empty-state">Aucune vente sur cette période.</div>@endforelse
    </section>
    <section class="panel"><div class="panel-heading"><h2>Clôtures de caisse</h2><span class="muted">Comptage physique</span></div>
        @forelse($closedRegisters as $register)<div class="close-report"><strong>{{ $register->closed_at->format('d/m/Y H:i') }}</strong><small>Ouverte par {{ $register->user->name }}</small><span>Écart CDF : {{ number_format((float)$register->actual_cdf-(float)$register->expected_cdf,2,',',' ') }}</span><span>Écart USD : {{ number_format((float)$register->actual_usd-(float)$register->expected_usd,2,',',' ') }}</span></div>@empty<div class="empty-state">Aucune clôture sur cette période.</div>@endforelse
    </section>
</div>
<section class="panel"><div class="panel-heading"><h2>Journal des recettes et dépenses</h2><span class="muted">Taux de change conservé pour chaque ligne</span></div>
    <div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Détail</th><th>Caissier</th><th>Montant réel</th><th>Équivalent CDF</th><th>Caisse</th></tr></thead><tbody>
    @forelse($movements as $movement)
        @php($typeLabels=['opening'=>'Fond initial','sale'=>'Vente','debt_payment'=>'Règlement dette','income'=>'Autre recette','expense'=>'Dépense','refund'=>'Remboursement','adjustment'=>'Correction'])
        <tr><td>{{ $movement->created_at->format('d/m/Y H:i') }}</td><td><span class="badge {{ $movement->direction==='in'?'badge-good':'badge-warn' }}">{{ $typeLabels[$movement->type] ?? $movement->type }}{{ $movement->voided_at?' · annulée':'' }}</span></td><td>{{ $movement->label }}</td><td>{{ $movement->user->name }}</td><td class="{{ $movement->direction==='in'?'text-in':'text-out' }}">{{ $movement->direction==='in'?'+':'−' }} {{ number_format($movement->amount,2,',',' ') }} {{ $movement->currency }}</td><td>{{ number_format($movement->cdf_equivalent,2,',',' ') }} CDF</td><td>#{{ $movement->cash_register_id }}</td></tr>
    @empty<tr><td colspan="7" class="empty-cell">Aucun mouvement de caisse sur cette période.</td></tr>@endforelse
    </tbody></table></div>{{ $movements->links() }}
</section>
@endsection
