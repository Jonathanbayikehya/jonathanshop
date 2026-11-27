<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()->with('categoryRecord')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('attribute_1', 'like', '%'.$request->q.'%')->orWhere('attribute_2', 'like', '%'.$request->q.'%')->orWhereHas('categoryRecord', fn ($category) => $category->where('name', 'like', '%'.$request->q.'%'))))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->input('stock') === 'low', fn ($q) => $q->whereColumn('stock_qty', '<=', 'min_stock_alert'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'restockProducts' => Product::where('is_active', true)->orderBy('name')->get(),
            'rate' => (float) Setting::current()->default_usd_to_cdf_rate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $openingStock = (int) $data['stock_qty'];
        $product = DB::transaction(function () use ($request, $data, $openingStock) {
            $product = Product::create($data);
            if ($openingStock > 0) {
                StockMovement::create([
                    'product_id' => $product->id, 'user_id' => $request->user()->id, 'type' => 'in',
                    'quantity' => $openingStock, 'unit_cost' => $product->purchase_price, 'currency' => $product->currency,
                    'note' => 'Stock initial',
                ]);
            }
            return $product;
        });

        return redirect()->route('products.index')->with('success', "Article {$product->name} créé.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        unset($data['stock_qty']); // Le stock passe exclusivement par les mouvements.
        $product->update($data);

        return back()->with('success', 'Article mis à jour.');
    }

    public function restock(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'in:CDF,USD'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            abort_if($data['currency'] !== $locked->currency, 422, 'La devise du réapprovisionnement doit être celle de l’article.');
            $locked->increment('stock_qty', $data['quantity']);
            $locked->update(['purchase_price' => $data['unit_cost']]);
            StockMovement::create([
                'product_id' => $locked->id, 'user_id' => $request->user()->id, 'type' => 'in',
                'quantity' => $data['quantity'], 'unit_cost' => $data['unit_cost'], 'currency' => $data['currency'],
                'note' => $data['note'] ?? 'Approvisionnement',
            ]);
        });

        return back()->with('success', 'Approvisionnement enregistré.');
    }

    public function restockSelected(Request $request): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:products,id']]);
        $product = Product::whereKey($data['product_id'])->firstOrFail();
        abort_unless($product->is_active, 422, 'Cet article est archivé et ne peut plus être approvisionné.');
        $request->merge(['currency' => $product->currency]);
        return $this->restock($request, $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        try {
            $product->delete();
        } catch (QueryException) {
            $product->update(['is_active' => false]);
            return back()->with('success', 'Article archivé car il figure déjà dans des ventes.');
        }

        return back()->with('success', 'Article supprimé.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'attribute_1' => ['nullable', 'string', 'max:100'],
            'attribute_2' => ['nullable', 'string', 'max:100'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:CDF,USD'],
            'stock_qty' => [$product ? 'sometimes' : 'required', 'integer', 'min:0', 'max:100000'],
            'min_stock_alert' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
        $data['category'] = Category::findOrFail($data['category_id'])->legacy_key ?? 'accessory';
        return $data;
    }
}
