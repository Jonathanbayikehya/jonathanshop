<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = Carbon::today();
        $rate = (float) Setting::current()->default_usd_to_cdf_rate;
        $cash = CashRegister::where('status', 'open')->latest('opened_at')->first();
        $sales = Sale::where('status', '<>', 'cancelled')->whereDate('sold_at', $today)->get();
        $expenses = Expense::whereDate('spent_at', $today)->get();
        $saleReceipts = CashMovement::where('type', 'sale')->whereDate('created_at', $today)->get();
        $debtReceipts = CashMovement::where('type', 'debt_payment')->whereDate('created_at', $today)->get();
        $otherIncome = CashMovement::where('type', 'income')->whereDate('created_at', $today)->get();
        $refunds = CashMovement::where('type', 'refund')->whereDate('created_at', $today)->get();
        $adjustments = CashMovement::where('type', 'adjustment')->whereDate('created_at', $today)->get();
        $toCdf = fn ($amount, $currency, $exchangeRate) => (float) $amount * ($currency === 'USD' ? (float) $exchangeRate : 1);
        $revenue = $saleReceipts->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate))
            + $debtReceipts->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $spent = $expenses->sum(fn ($expense) => $toCdf($expense->amount, $expense->currency, $expense->exchange_rate));
        $expenseReversals = $adjustments->where('source_type', 'expense_void')->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $externalReceipts = $otherIncome->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $revenue += $externalReceipts - $refunds->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate))
            + $adjustments->sum(fn ($movement) => ($movement->direction === 'in' ? 1 : -1) * $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $profit = $sales->sum(function ($sale) use ($toCdf) {
            $margin = $sale->items->sum(fn ($item) => (float) $item->subtotal - ((float) $item->purchase_price_snapshot * $item->quantity));
            return $toCdf($margin - (float) $sale->discount, $sale->currency, $sale->exchange_rate);
        }) - $spent + $expenseReversals;
        $lowStock = Product::where('is_active', true)->whereColumn('stock_qty', '<=', 'min_stock_alert')->count();

        return view('dashboard', [
            'revenueCdf' => $revenue, 'expensesCdf' => $spent, 'netCdf' => $revenue - $spent, 'profitCdf' => $profit,
            'creditCount' => Sale::where('status', 'credit')->where('due_amount', '>', 0)->count(),
            'lowStockCount' => $lowStock, 'cashRegister' => $cash, 'todaySalesCount' => $sales->count(),
            'bestSellers' => \App\Models\SaleItem::query()->selectRaw('product_name, SUM(quantity) as sold_qty')
                ->whereHas('sale', fn ($query) => $query->where('status', '<>', 'cancelled')->whereDate('sold_at', $today))
                ->groupBy('product_name')->orderByDesc('sold_qty')->limit(5)->get(),
        ]);
    }
}
