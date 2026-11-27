@extends('layouts.app')
@section('title', 'Journal des opérations · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ADMINISTRATION</p><h1>Journal des opérations</h1><p class="muted">Les modifications, annulations et réouvertures faites par les vendeurs et l’administrateur sont conservées ici.</p></div></div>
<section class="panel"><div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Qui</th><th>Opération</th><th>Action</th><th>Motif</th><th>Détails</th></tr></thead>
    <tbody>
    @forelse($operations as $operation)
        @php($labels=['sale'=>'Vente','cash_income'=>'Recette de caisse','expense'=>'Dépense','cash_register'=>'Caisse','debt_payment'=>'Règlement dette'])
        @php($actions=['updated'=>'Modifiée','deleted'=>'Annulée','cancelled'=>'Vente annulée','closed'=>'Caisse clôturée','reopened'=>'Clôture annulée','auto_opened'=>'Ouverture automatique'])
        <tr>
            <td>{{ $operation->created_at->format('d/m/Y H:i:s') }}</td>
            <td>{{ $operation->user->name }}<small class="block muted">{{ $operation->user->role === 'admin' ? 'Administrateur' : 'Vendeur' }}</small></td>
            <td>{{ $labels[$operation->operation_type] ?? $operation->operation_type }} #{{ $operation->operation_id }}</td>
            <td><span class="badge {{ in_array($operation->action,['deleted','cancelled'])?'badge-warn':'badge-good' }}">{{ $actions[$operation->action] ?? $operation->action }}</span></td>
            <td>{{ $operation->reason ?: '—' }}</td>
            <td><details><summary>Comparer avant et après</summary><div class="audit-grid">
                @if($operation->operation_type === 'sale' && is_array($operation->before_values) && array_key_exists('items', $operation->before_values))
                    @include('sales.partials.sale-snapshot', ['snapshot' => $operation->before_values, 'heading' => 'Avant'])
                    @include('sales.partials.sale-snapshot', ['snapshot' => $operation->after_values ?? [], 'heading' => 'Après'])
                @else
                    <section class="operation-change"><h3>Avant</h3>@include('operations.value-list', ['values' => $operation->before_values ?? []])</section>
                    <section class="operation-change"><h3>Après</h3>@include('operations.value-list', ['values' => $operation->after_values ?? []])</section>
                @endif
            </div></details></td>
        </tr>
    @empty<tr><td colspan="6" class="empty-cell">Aucune opération modifiée ou annulée.</td></tr>@endforelse
    </tbody>
</table></div>{{ $operations->links() }}</section>
@endsection
