@extends('layouts.app')
@section('title', 'Corrections de ventes · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Corrections de ventes</h1><p class="muted">Chaque correction effectuée par un vendeur ou un administrateur apparaît ici.</p></div></div>
<section class="panel">
    @forelse($edits as $edit)
        <article class="audit-entry">
            <div class="panel-heading"><div><h2>Vente #{{ str_pad($edit->sale_id, 6, '0', STR_PAD_LEFT) }}</h2><span class="muted">Modifiée par {{ $edit->user->name }} · {{ $edit->created_at->format('d/m/Y à H:i') }}</span></div><a class="button button-light button-small" href="{{ route('sales.receipt', $edit->sale) }}">Voir le reçu</a></div>
            <p><strong>Motif :</strong> {{ $edit->reason }}</p>
            <details><summary>Voir les reçus avant et après</summary>
                <div class="audit-grid">
                    @include('sales.partials.sale-snapshot', ['snapshot' => $edit->before_values ?? [], 'heading' => 'Avant correction'])
                    @include('sales.partials.sale-snapshot', ['snapshot' => $edit->after_values ?? [], 'heading' => 'Après correction'])
                </div>
            </details>
        </article>
    @empty
        <div class="empty-state">Aucune correction de vente pour le moment.</div>
    @endforelse
    {{ $edits->links() }}
</section>
@endsection
