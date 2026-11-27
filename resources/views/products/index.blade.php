@extends('layouts.app')
@section('title', 'Articles & stock · Jonathan Shop')
@section('content')
<div class="page-heading">
    <div><p class="eyebrow">CATALOGUE</p><h1>Articles & stock</h1><p class="muted">Gérez vos articles et les catégories de la boutique.</p></div>
    @if(auth()->user()->role === 'admin')<div class="button-row"><a href="#new-product" class="button button-primary">＋ Ajouter un article</a><a href="#new-category" class="button button-light">＋ Ajouter une catégorie</a>@if($restockProducts->isNotEmpty())<a href="#restock" class="button button-light">＋ Approvisionner</a>@endif</div>@endif
</div>
@if(auth()->user()->role === 'admin')
<section class="panel" id="restock"><h2>Approvisionner le stock</h2><p class="muted">Choisissez un article, indiquez la quantité reçue et son nouveau coût d’achat.</p>
    @if($restockProducts->isNotEmpty())
    <form method="post" action="{{ route('products.restock-selected') }}" class="form-grid" id="restock-form">@csrf
        <label>Article<select name="product_id" id="restock-product" required>@foreach($restockProducts as $item)<option value="{{ $item->id }}" data-currency="{{ $item->currency }}" data-cost="{{ $item->purchase_price }}">{{ $item->name }} (stock {{ $item->stock_qty }})</option>@endforeach</select></label>
        <label>Quantité reçue<input type="number" min="1" max="100000" name="quantity" placeholder="Ex. 10" required></label>
        <label>Coût d’achat par article<input type="number" min="0" step="0.01" id="restock-cost" name="unit_cost" required></label>
        <label>Devise<input id="restock-currency" value="CDF" readonly></label>
        <label>Note (facultatif)<input name="note" maxlength="255" placeholder="Fournisseur ou référence"></label>
        <div class="form-actions"><button class="button button-primary">Enregistrer l’approvisionnement</button></div>
    </form>
    @else<div class="empty-state">Ajoutez d’abord un article avant de l’approvisionner.</div>@endif
</section>
<script>
(() => {
    const product = document.getElementById('restock-product');
    if (!product) return;
    const updateRestockFields = () => {
        const option = product.selectedOptions[0];
        if (!option) return;
        document.getElementById('restock-cost').value = option.dataset.cost;
        document.getElementById('restock-currency').value = option.dataset.currency;
    };
    product.addEventListener('change', updateRestockFields);
    updateRestockFields();
})();
</script>
@endif
<section class="panel">
    <form method="get" class="filter-row">
        <input name="q" value="{{ request('q') }}" placeholder="Rechercher nom, modèle ou pointure…">
        <select name="category"><option value="">Toutes les catégories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)request('category')===(string)$category->id)>{{ $category->name }}</option>@endforeach</select>
        <button class="button button-light">Filtrer</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Article</th><th>Catégorie</th><th>Prix de vente</th><th>Stock</th>@if(auth()->user()->role==='admin')<th>Prix d’achat</th><th>Actions</th>@endif</tr></thead><tbody>
    @forelse($products as $product)
    <tr>
        <td><strong>{{ $product->name }}</strong><small class="block muted">{{ collect([$product->attribute_1,$product->attribute_2])->filter()->join(' · ') }}</small></td>
        <td>{{ $product->categoryRecord?->name ?? ($product->category==='sandal'?'Sandale':'Accessoire téléphone') }}</td>
        <td>{{ number_format($product->sale_price, 2, ',', ' ') }} {{ $product->currency }}</td>
        <td><span class="badge {{ $product->is_low_stock?'badge-warn':'badge-good' }}">{{ $product->stock_qty }} unité(s){{ $product->is_low_stock?' · bas':'' }}</span></td>
        @if(auth()->user()->role==='admin')
        <td>{{ number_format($product->purchase_price, 2, ',', ' ') }} {{ $product->currency }}</td>
        <td><details class="actions-menu"><summary>Gérer</summary><div class="details-box">
            <form method="post" action="{{ route('products.update',$product) }}" class="compact-form product-edit-form" data-rate="{{ number_format($rate, 4, '.', '') }}">@csrf @method('PUT')
                <strong>Modifier l’article</strong><input name="name" value="{{ $product->name }}" required>
                <label>Catégorie<select name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((int)$product->category_id===(int)$category->id)>{{ $category->name }}</option>@endforeach</select></label>
                <input name="attribute_1" value="{{ $product->attribute_1 }}" placeholder="Pointure / compatibilité"><input name="attribute_2" value="{{ $product->attribute_2 }}" placeholder="Couleur / modèle">
                <label>Devise<select class="product-edit-currency" name="currency"><option value="CDF" @selected($product->currency==='CDF')>CDF</option><option value="USD" @selected($product->currency==='USD')>USD</option></select></label>
                <label><span class="product-edit-price-label">Prix d’achat ({{ $product->currency }})</span><input class="product-edit-purchase" type="number" min="0" step="0.01" name="purchase_price" value="{{ $product->purchase_price }}" required></label>
                <label><span class="product-edit-price-label">Prix de vente ({{ $product->currency }})</span><input class="product-edit-sale" type="number" min="0.01" step="0.01" name="sale_price" value="{{ $product->sale_price }}" required></label>
                <small>Les prix sont convertis au taux de {{ number_format($rate, 2, ',', ' ') }} CDF pour 1 USD. Les ventes déjà enregistrées gardent leur devise d’origine.</small>
                <label>Seuil d’alerte<input type="number" min="0" name="min_stock_alert" value="{{ $product->min_stock_alert }}" required></label><button class="button button-light">Enregistrer</button>
            </form>
            <form method="post" action="{{ route('products.destroy',$product) }}" onsubmit="return confirm('Archiver ou supprimer cet article ?')">@csrf @method('DELETE')<button class="button button-danger">Supprimer / archiver</button></form>
        </div></details></td>
        @endif
    </tr>
    @empty<tr><td colspan="6" class="empty-cell">Aucun article ne correspond à la recherche.</td></tr>@endforelse
    </tbody></table></div>{{ $products->links() }}
</section>
<script>
document.querySelectorAll('.product-edit-form').forEach(form => {
    const currency = form.querySelector('.product-edit-currency');
    const purchase = form.querySelector('.product-edit-purchase');
    const sale = form.querySelector('.product-edit-sale');
    const rate = Number(form.dataset.rate);
    let current = currency.value;
    currency.addEventListener('change', () => {
        const next = currency.value;
        if (next !== current) {
            const convert = value => current === 'USD' ? Number(value || 0) * rate : Number(value || 0) / rate;
            purchase.value = convert(purchase.value).toFixed(2);
            sale.value = convert(sale.value).toFixed(2);
            current = next;
        }
        form.querySelectorAll('.product-edit-price-label').forEach(label => {
            label.textContent = label.textContent.startsWith('Prix d’achat') ? 'Prix d’achat (' + current + ')' : 'Prix de vente (' + current + ')';
        });
    });
});
</script>
@if(auth()->user()->role==='admin')
<section class="panel" id="new-product"><h2>Ajouter un article</h2><form method="post" action="{{ route('products.store') }}" class="form-grid">@csrf
    <label>Nom<input name="name" value="{{ old('name') }}" required></label>
    <label>Catégorie<select name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)old('category_id')===(string)$category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Attribut 1 <small>(pointure ou compatibilité)</small><input name="attribute_1"></label><label>Attribut 2 <small>(couleur ou modèle)</small><input name="attribute_2"></label>
    <label>Prix d’achat<input type="number" min="0" step="0.01" name="purchase_price" required></label><label>Prix de vente<input type="number" min="0.01" step="0.01" name="sale_price" required></label>
    <label>Devise<select name="currency"><option>CDF</option><option>USD</option></select></label><label>Stock initial<input type="number" min="0" name="stock_qty" value="0" required></label>
    <label>Seuil d’alerte<input type="number" min="0" name="min_stock_alert" value="{{ \App\Models\Setting::current()->low_stock_threshold }}" required></label>
    <div class="form-actions"><button class="button button-primary">Créer l’article</button></div>
</form></section>
@endif
@if(auth()->user()->role==='admin')
<section class="panel" id="new-category"><h2>Ajouter une catégorie</h2><p class="muted">Exemple : montres, sacs ou vêtements. La nouvelle catégorie sera disponible pour les prochains articles.</p><form method="post" action="{{ route('categories.store') }}" class="form-grid">@csrf
    <label>Nom de la catégorie<input name="name" value="{{ old('name') }}" maxlength="80" placeholder="Exemple : Montres" required></label>
    <div class="form-actions"><button class="button button-primary">Ajouter la catégorie</button></div>
</form></section>
@endif
@endsection
