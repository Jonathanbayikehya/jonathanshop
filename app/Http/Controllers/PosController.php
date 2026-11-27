<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleEdit;
use App\Models\OperationAudit;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function history(Request $request): View
    {
        $query = Sale::with(['items', 'user'])->latest('sold_at');
        if ($request->user()->role !== 'admin') {
            $query->where(function ($sales) use ($request) {
                $sales->where('user_id', $request->user()->id)
                    ->orWhereHas('user', fn ($user) => $user->where('role', 'admin'));
            });
        }

        return view('sales.index', ['sales' => $query->paginate(25)]);
    }

    public function edit(Request $request, Sale $sale): View
    {
        $this->authorizeSaleEdit($request, $sale);
        abort_if($sale->status === 'cancelled', 422, 'Cette vente est annulée et ne peut plus être modifiée.');
        $sale->load('items');
        $existingIds = $sale->items->pluck('product_id')->filter()->all();
        $products = Product::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $existingIds))
            ->orderBy('name')->get();
        $editItems = old('items');
        if (!$editItems) {
            $editItems = $sale->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all();
        }
        $editItems = array_values($editItems);

        return view('sales.edit', compact('sale', 'products', 'editItems'));
    }

    public function updateSale(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeSaleEdit($request, $sale);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'currency' => ['required', 'in:CDF,USD'],
            'customer_name' => ['nullable', 'string', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'discount' => ['required', 'numeric', 'min:0'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0'],
        ], [
            'reason.required' => 'Expliquez brièvement la correction.',
            'reason.min' => 'Le motif doit contenir au moins 3 caractères.',
            'discount.required' => 'Entrez une remise, ou mettez 0.',
            'paid_amount.required' => 'Entrez le total déjà payé par le client.',
            'paid_amount.numeric' => 'Le montant déjà payé doit être écrit en chiffres.',
            'paid_amount.min' => 'Le montant déjà payé ne peut pas être négatif.',
            'items.required' => 'Ajoutez au moins un article à la vente.',
            'items.min' => 'Ajoutez au moins un article à la vente.',
            'items.*.product_id.required' => 'Choisissez un article pour chaque ligne.',
            'items.*.product_id.exists' => 'Un article choisi n’existe plus. Choisissez un autre article.',
            'items.*.quantity.required' => 'Entrez la quantité pour chaque article.',
            'items.*.quantity.integer' => 'La quantité doit être un nombre entier.',
            'items.*.quantity.min' => 'La quantité doit être au moins 1.',
            'items.*.unit_price.required' => 'Entrez le prix de vente pour chaque article.',
            'items.*.unit_price.numeric' => 'Le prix doit être écrit en chiffres.',
            'items.*.unit_price.gt' => 'Le prix doit être supérieur à 0.',
        ]);

        DB::transaction(function () use ($request, $sale, $data) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $this->authorizeSaleEdit($request, $sale);
            if ($sale->status === 'cancelled') $this->saleEditError('reason', 'Cette vente a déjà été annulée.');
            $oldItems = $sale->items()->lockForUpdate()->get();
            $before = $this->saleSnapshot($sale, $oldItems);
            $oldQuantities = $oldItems->whereNotNull('product_id')->groupBy('product_id')->map(fn ($items) => $items->sum('quantity'));
            $productIds = collect($data['items'])->pluck('product_id')->merge($oldQuantities->keys())->unique()->sort()->values();
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $newLines = [];
            $newQuantities = [];
            $gross = 0.0;
            foreach ($data['items'] as $line) {
                $product = $products->get((int) $line['product_id']);
                if (!$product || (!$product->is_active && !$oldQuantities->has($product->id))) $this->saleEditError('items', 'Cet article n’est plus disponible. Choisissez un autre article.');
                if ($product->currency !== $data['currency']) $this->saleEditError('items', 'Choisissez des articles qui utilisent tous la devise sélectionnée.');
                $quantity = (int) $line['quantity'];
                $price = round((float) $line['unit_price'], 2);
                $subtotal = round($quantity * $price, 2);
                $gross += $subtotal;
                $newQuantities[$product->id] = ($newQuantities[$product->id] ?? 0) + $quantity;
                $newLines[] = [$product, $quantity, $price, $subtotal];
            }

            $discount = round((float) $data['discount'], 2);
            if ($discount >= $gross) $this->saleEditError('discount', 'La remise doit être plus petite que le sous-total.');
            $net = round($gross - $discount, 2);
            $oldPaid = (float) $sale->paid_amount;
            $newPaid = round((float) $data['paid_amount'], 2);
            if ($newPaid > $net) $this->saleEditError('paid_amount', 'Le total payé ne peut pas dépasser le nouveau total de la vente.');
            $cashChange = round($newPaid - $oldPaid, 2);
            $refund = max(0, round(-$cashChange, 2));
            $extraPayment = max(0, $cashChange);
            $newDue = round($net - $newPaid, 2);
            $oldCurrency = $sale->currency;
            $newCurrency = $data['currency'];
            $currencyChanged = $oldCurrency !== $newCurrency;
            $exchangeRate = (float) $sale->exchange_rate ?: (float) Setting::current()->default_usd_to_cdf_rate;
            if ($newDue > 0) {
                if (blank($data['customer_name'] ?? null) || blank($data['customer_phone'] ?? null)) $this->saleEditError('customer_name', 'Pour garder un montant à payer, entrez le nom et le téléphone du client.');
            }

            $register = null;
            if (($currencyChanged && ($oldPaid > 0 || $newPaid > 0)) || (!$currencyChanged && $cashChange != 0.0)) {
                $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->first();
                if (!$register) $this->saleEditError('paid_amount', 'Ouvrez la caisse pour encaisser ou rembourser le client.');
                $refundCurrency = $currencyChanged ? $oldCurrency : $sale->currency;
                $refundAmount = $currencyChanged ? $oldPaid : $refund;
                if ($refundAmount > 0) {
                    $balanceColumn = $refundCurrency === 'USD' ? 'expected_usd' : 'expected_cdf';
                    if ((float) $register->{$balanceColumn} < $refundAmount) $this->saleEditError('paid_amount', 'Le solde de la caisse ne suffit pas pour rembourser le montant déjà payé dans l’ancienne devise.');
                }
            }

            foreach ($products as $product) {
                $oldQty = (int) ($oldQuantities[$product->id] ?? 0);
                $newQty = (int) ($newQuantities[$product->id] ?? 0);
                $available = (int) $product->stock_qty + $oldQty;
                if ($newQty > $available) $this->saleEditError('items', "Il ne reste pas assez de « {$product->name} » en stock.");
                $product->stock_qty = $available - $newQty;
                $product->save();
            }

            foreach ($oldItems as $oldItem) {
                if ($oldItem->product_id && $oldItem->quantity > 0) {
                    StockMovement::create([
                        'product_id' => $oldItem->product_id, 'user_id' => $request->user()->id, 'type' => 'in',
                        'quantity' => $oldItem->quantity, 'unit_cost' => $oldItem->purchase_price_snapshot,
                        'currency' => $oldCurrency, 'note' => 'Retour avant correction vente #'.$sale->id,
                    ]);
                }
            }
            $sale->items()->delete();
            foreach ($newLines as [$product, $quantity, $price, $subtotal]) {
                $sale->items()->create([
                    'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $quantity,
                    'unit_price' => $price, 'purchase_price_snapshot' => $product->purchase_price, 'subtotal' => $subtotal,
                ]);
                StockMovement::create([
                    'product_id' => $product->id, 'user_id' => $request->user()->id, 'type' => 'out',
                    'quantity' => $quantity, 'unit_cost' => $product->purchase_price,
                    'currency' => $product->currency, 'note' => 'Vente corrigée #'.$sale->id,
                ]);
            }

            $sale->customer_name = $data['customer_name'] ?? null;
            $sale->customer_phone = $data['customer_phone'] ?? null;
            $sale->total_amount = $gross;
            $sale->discount = $discount;
            $sale->paid_amount = $newPaid;
            $sale->due_amount = $newDue;
            $sale->currency = $newCurrency;
            $sale->exchange_rate = $exchangeRate;
            $sale->status = $newDue > 0 ? 'credit' : 'paid';
            if ($extraPayment > 0 && !$sale->cash_register_id) $sale->cash_register_id = $register->id;
            $sale->save();
            $after = $this->saleSnapshot($sale, $sale->items()->get());
            $edit = SaleEdit::create([
                'sale_id' => $sale->id, 'user_id' => $request->user()->id,
                'reason' => $data['reason'], 'before_values' => $before, 'after_values' => $after,
            ]);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'sale', 'operation_id' => $sale->id,
                'action' => 'updated', 'summary' => 'Vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT).' modifiée',
                'reason' => $data['reason'], 'before_values' => $before, 'after_values' => $after,
            ]);

            if ($currencyChanged) {
                if ($oldPaid > 0) {
                    $oldBalanceColumn = $oldCurrency === 'USD' ? 'expected_usd' : 'expected_cdf';
                    $register->decrement($oldBalanceColumn, $oldPaid);
                    CashMovement::create([
                        'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                        'type' => 'refund', 'direction' => 'out',
                        'label' => 'Conversion devise vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT).' · remboursement '.$oldCurrency,
                        'amount' => $oldPaid, 'currency' => $oldCurrency, 'exchange_rate' => $exchangeRate,
                        'source_type' => 'sale_edit_currency', 'source_id' => $edit->id,
                    ]);
                }
                if ($newPaid > 0) {
                    $newBalanceColumn = $newCurrency === 'USD' ? 'expected_usd' : 'expected_cdf';
                    $register->increment($newBalanceColumn, $newPaid);
                    CashMovement::create([
                        'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                        'type' => 'sale', 'direction' => 'in',
                        'label' => 'Conversion devise vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT).' · encaissement '.$newCurrency,
                        'amount' => $newPaid, 'currency' => $newCurrency, 'exchange_rate' => $exchangeRate,
                        'source_type' => 'sale_edit_currency', 'source_id' => $edit->id,
                    ]);
                }
            } elseif ($extraPayment > 0) {
                $balanceColumn = $newCurrency === 'USD' ? 'expected_usd' : 'expected_cdf';
                $register->increment($balanceColumn, $extraPayment);
                CashMovement::create([
                    'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                    'type' => 'sale', 'direction' => 'in',
                    'label' => 'Paiement ajouté après modification vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                    'amount' => $extraPayment, 'currency' => $newCurrency, 'exchange_rate' => $exchangeRate,
                    'source_type' => 'sale_edit_payment', 'source_id' => $edit->id,
                ]);
            } elseif ($refund > 0) {
                $balanceColumn = $newCurrency === 'USD' ? 'expected_usd' : 'expected_cdf';
                $register->decrement($balanceColumn, $refund);
                CashMovement::create([
                    'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                    'type' => 'refund', 'direction' => 'out',
                    'label' => 'Remboursement après correction vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                    'amount' => $refund, 'currency' => $newCurrency, 'exchange_rate' => $exchangeRate,
                    'source_type' => 'sale_edit', 'source_id' => $edit->id,
                ]);
            }
        });

        return redirect()->route('sales.index')->with('success', 'Vente modifiée. L’administrateur peut voir le changement dans le journal.');
    }

    public function cancelSale(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeSaleEdit($request, $sale);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($request, $sale, $data) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $this->authorizeSaleEdit($request, $sale);
            abort_if($sale->status === 'cancelled', 422, 'Cette vente est déjà annulée.');
            $items = $sale->items()->lockForUpdate()->get();
            $before = $this->saleSnapshot($sale, $items);
            $paid = (float) $sale->paid_amount;
            $register = null;
            if ($paid > 0) {
                $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->first();
                abort_unless($register, 422, 'Ouvrez la caisse pour rembourser les sommes déjà reçues.');
                $balanceColumn = $sale->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
                abort_if((float) $register->{$balanceColumn} < $paid, 422, 'Le solde de la caisse ne permet pas de rembourser cette vente.');
            }
            foreach ($items as $item) {
                if (!$item->product_id) continue;
                $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                if (!$product) continue;
                $product->increment('stock_qty', $item->quantity);
                StockMovement::create([
                    'product_id' => $product->id, 'user_id' => $request->user()->id, 'type' => 'in',
                    'quantity' => $item->quantity, 'unit_cost' => $item->purchase_price_snapshot,
                    'currency' => $sale->currency, 'note' => 'Retour après annulation vente #'.$sale->id,
                ]);
            }
            $sale->paid_amount = 0;
            $sale->due_amount = 0;
            $sale->status = 'cancelled';
            $sale->save();
            $after = $this->saleSnapshot($sale, $items);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'sale', 'operation_id' => $sale->id,
                'action' => 'cancelled', 'summary' => 'Vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT).' annulée',
                'reason' => $data['reason'], 'before_values' => $before, 'after_values' => $after,
            ]);
            if ($paid > 0) {
                $balanceColumn = $sale->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
                $register->decrement($balanceColumn, $paid);
                CashMovement::create([
                    'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                    'type' => 'refund', 'direction' => 'out',
                    'label' => 'Remboursement vente annulée #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                    'amount' => $paid, 'currency' => $sale->currency, 'exchange_rate' => $sale->exchange_rate,
                    'source_type' => 'sale_cancel', 'source_id' => $sale->id,
                ]);
            }
        });

        return back()->with('success', 'Vente annulée. Le stock et la caisse ont été ajustés et l’action a été enregistrée pour l’administrateur.');
    }

    private function authorizeSaleEdit(Request $request, Sale $sale): void
    {
        abort_unless($request->user()->role === 'admin' || (int) $sale->user_id === (int) $request->user()->id, 403);
    }

    private function saleEditError(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function saleSnapshot(Sale $sale, $items): array
    {
        return [
            'customer_name' => $sale->customer_name, 'customer_phone' => $sale->customer_phone,
            'total_amount' => (float) $sale->total_amount, 'discount' => (float) $sale->discount,
            'paid_amount' => (float) $sale->paid_amount, 'due_amount' => (float) $sale->due_amount,
            'currency' => $sale->currency, 'status' => $sale->status,
            'items' => $items->map(fn ($item) => [
                'product_id' => $item->product_id, 'product_name' => $item->product_name,
                'quantity' => (int) $item->quantity, 'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
            ])->values()->all(),
        ];
    }

    public function create(): View
    {
        return view('sales.create', [
            'products' => Product::with('categoryRecord')->where('is_active', true)->where('stock_qty', '>', 0)->orderBy('name')->get(),
            'rate' => Setting::current()->default_usd_to_cdf_rate,
            'cashRegister' => CashRegister::where('status', 'open')->latest('opened_at')->first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'uuid' => ['nullable', 'uuid'],
            'offline_user_id' => ['nullable', 'integer'],
            'currency' => ['required', 'in:CDF,USD'],
            'payment_mode' => ['nullable', 'in:cash,credit'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'customer_name' => ['nullable', 'string', 'max:160'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        abort_if(! empty($data['offline_user_id']) && (int) $data['offline_user_id'] !== (int) $request->user()->id, 403, 'Connectez-vous avec le compte qui a enregistré cette vente hors ligne.');

        try {
            $sale = DB::transaction(function () use ($request, $data) {
                if (! empty($data['uuid']) && ($existing = Sale::where('uuid', $data['uuid'])->first())) return $existing;
                $rate = (float) Setting::current()->default_usd_to_cdf_rate;
                $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->first();
                $currency = $data['currency'];
                $lines = [];
                $gross = 0.0;
                foreach ($data['items'] as $item) {
                    $product = Product::whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                    abort_unless($product->is_active, 422, 'Un article du panier n’est plus disponible.');
                    abort_if($product->currency !== $currency, 422, 'Les articles du panier doivent avoir la même devise.');
                    abort_if($product->stock_qty < $item['quantity'], 422, "Stock insuffisant pour {$product->name}.");
                    $subtotal = (float) $product->sale_price * (int) $item['quantity'];
                    $gross += $subtotal;
                    $lines[] = [$product, (int) $item['quantity'], $subtotal];
                }
                $discount = (float) ($data['discount'] ?? 0);
                abort_if($discount >= $gross && $gross > 0, 422, 'La remise doit être inférieure au total.');
                $net = round($gross - $discount, 2);
                $tendered = round((float) $data['amount_paid'], 2);
                $paymentMode = $data['payment_mode'] ?? ($tendered >= $net ? 'cash' : 'credit');
                if ($paymentMode === 'cash') {
                    abort_if($tendered < $net, 422, 'Le paiement comptant doit couvrir le total. Choisissez « À crédit » pour enregistrer une avance.');
                } else {
                    abort_if($tendered >= $net, 422, 'Pour une vente à crédit, l’avance doit être inférieure au total. Choisissez « Paiement complet » si le client paie tout.');
                }
                $paid = min($net, $tendered);
                $due = round($net - $paid, 2);
                if ($due > 0) {
                    abort_if(blank($data['customer_name'] ?? null), 422, 'Le nom du client est obligatoire pour une vente à crédit.');
                    abort_if(blank($data['customer_phone'] ?? null), 422, 'Le téléphone du client est obligatoire pour une vente à crédit.');
                }
                abort_if($paid > 0 && ! $register, 422, 'Ouvrez la caisse avant d’encaisser une vente.');
                $sale = Sale::create([
                    'uuid' => $data['uuid'] ?? (string) Str::uuid(), 'user_id' => $request->user()->id,
                    'cash_register_id' => $paid > 0 ? $register->id : null,
                    'customer_name' => $data['customer_name'] ?? null, 'customer_phone' => $data['customer_phone'] ?? null,
                    'total_amount' => $gross, 'discount' => $discount, 'paid_amount' => $paid, 'due_amount' => $due,
                    'currency' => $currency, 'exchange_rate' => $rate, 'status' => $due > 0 ? 'credit' : 'paid', 'sold_at' => now(),
                ]);
                foreach ($lines as [$product, $quantity, $subtotal]) {
                    SaleItem::create([
                        'sale_id' => $sale->id, 'product_id' => $product->id, 'product_name' => $product->name,
                        'quantity' => $quantity, 'unit_price' => $product->sale_price,
                        'purchase_price_snapshot' => $product->purchase_price, 'subtotal' => $subtotal,
                    ]);
                    $product->decrement('stock_qty', $quantity);
                    StockMovement::create([
                        'product_id' => $product->id, 'user_id' => $request->user()->id, 'type' => 'out',
                        'quantity' => $quantity, 'unit_cost' => $product->purchase_price, 'currency' => $product->currency,
                        'note' => 'Vente '.$sale->uuid,
                    ]);
                }
                if ($paid > 0) {
                    $this->addToRegister(
                        $register, $paid, $currency, (int) $request->user()->id,
                        'sale', 'Vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT), 'sale', $sale->id, $rate,
                    );
                }

                return $sale;
            });
        } catch (QueryException $exception) {
            if (! empty($data['uuid']) && $sale = Sale::with('items')->where('uuid', $data['uuid'])->first()) {
                return redirect()->route('sales.receipt', $sale)->with('success', 'Cette vente synchronisée a déjà été enregistrée.');
            }
            throw $exception;
        }

        return redirect()->route('sales.receipt', $sale)->with('success', 'Vente enregistrée.');
    }

    public function receipt(Sale $sale): View
    {
        return view('sales.receipt', ['sale' => $sale->load(['items', 'user'])]);
    }

    public function credits(): View
    {
        return view('sales.credits', [
            'sales' => Sale::with('items')->where('status', 'credit')->where('due_amount', '>', 0)->latest('sold_at')->paginate(20),
            'register' => CashRegister::where('status', 'open')->latest('opened_at')->first(),
            'rate' => Setting::current()->default_usd_to_cdf_rate,
        ]);
    }

    public function payDebt(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:CDF,USD'],
        ], [
            'amount.required' => 'Entrez le montant reçu aujourd’hui.',
            'amount.numeric' => 'Le montant doit être écrit en chiffres.',
            'amount.gt' => 'Le paiement doit être supérieur à 0.',
            'currency.required' => 'Choisissez la devise reçue.',
            'currency.in' => 'Choisissez CDF ou USD.',
        ]);
        $remaining = DB::transaction(function () use ($request, $sale, $data) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->first();
            if (!$register) throw ValidationException::withMessages(['amount' => 'Ouvrez la caisse avant d’enregistrer ce paiement.']);
            $rate = (float) Setting::current()->default_usd_to_cdf_rate;
            $amount = round((float) $data['amount'], 2);
            $saleCurrency = $sale->currency;
            $applied = $data['currency'] === $saleCurrency ? $amount
                : ($data['currency'] === 'CDF' ? $amount / $rate : $amount * $rate);
            if ($applied - (float) $sale->due_amount > 0.01) {
                throw ValidationException::withMessages(['amount' => 'Ce montant dépasse le reste dû. Entrez un montant plus petit ou égal au solde.']);
            }
            $applied = min(round($applied, 2), (float) $sale->due_amount);
            $payment = DebtPayment::create([
                'sale_id' => $sale->id, 'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'amount_paid' => $amount, 'applied_amount' => $applied, 'currency' => $data['currency'],
                'exchange_rate' => $rate, 'paid_at' => now(),
            ]);
            $sale->paid_amount = (float) $sale->paid_amount + $applied;
            $sale->due_amount = max(0, round((float) $sale->due_amount - $applied, 2));
            if ($sale->due_amount <= 0.01) { $sale->due_amount = 0; $sale->status = 'paid'; }
            $sale->save();
            $this->addToRegister(
                $register, $amount, $data['currency'], (int) $request->user()->id,
                'debt_payment', 'Règlement de dette · vente #'.str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT),
                'debt_payment', $payment->id, $rate,
            );
            return (float) $sale->due_amount;
        });

        return back()->with('success', $remaining <= 0 ? 'Paiement reçu : la dette est soldée.' : 'Paiement reçu : le solde restant est de '.number_format($remaining, 2, ',', ' ').' '.$sale->currency.'.');
    }

    private function addToRegister(CashRegister $register, float $amount, string $currency, int $userId, string $type, string $label, string $sourceType, int $sourceId, float $rate): void
    {
        $column = $currency === 'USD' ? 'expected_usd' : 'expected_cdf';
        $register->increment($column, $amount);
        CashMovement::create([
            'cash_register_id' => $register->id, 'user_id' => $userId, 'type' => $type, 'direction' => 'in',
            'label' => $label, 'amount' => $amount, 'currency' => $currency, 'exchange_rate' => $rate,
            'source_type' => $sourceType, 'source_id' => $sourceId,
        ]);
    }
}
