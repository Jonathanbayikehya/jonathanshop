<?php

namespace App\Http\Controllers;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Expense;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? today()->toDateString())->endOfDay();
        if ($to->lt($from)) {
            return back()->withErrors(['to' => 'La date de fin doit être égale ou postérieure à la date de début.']);
        }
        $sales = Sale::with('items')->where('status', '<>', 'cancelled')->whereBetween('sold_at', [$from, $to])->get();
        $expenses = Expense::whereNull('cancelled_at')->whereBetween('spent_at', [$from, $to])->get();
        $saleReceipts = CashMovement::where('type', 'sale')->whereBetween('created_at', [$from, $to])->get();
        $debtReceipts = CashMovement::where('type', 'debt_payment')->whereBetween('created_at', [$from, $to])->get();
        $externalIncome = CashMovement::where('type', 'income')->whereBetween('created_at', [$from, $to])->get();
        $refunds = CashMovement::where('type', 'refund')->whereBetween('created_at', [$from, $to])->get();
        $adjustments = CashMovement::where('type', 'adjustment')->whereBetween('created_at', [$from, $to])->get();
        $toCdf = fn ($amount, $currency, $rate) => round((float) $amount * ($currency === 'USD' ? (float) $rate : 1), 2);
        $expenseAdjustmentsCdf = $adjustments->where('source_type', 'expense_void')->sum(fn ($movement) => ($movement->direction === 'in' ? 1 : -1) * $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));

        $salesCdf = $sales->sum(fn ($sale) => $toCdf((float) $sale->total_amount - (float) $sale->discount, $sale->currency, $sale->exchange_rate));
        $salesCollectedCdf = $saleReceipts->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $debtReceiptsCdf = $debtReceipts->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $externalIncomeCdf = $externalIncome->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $refundsCdf = $refunds->sum(fn ($movement) => $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $adjustmentsCdf = $adjustments->sum(fn ($movement) => ($movement->direction === 'in' ? 1 : -1) * $toCdf($movement->amount, $movement->currency, $movement->exchange_rate));
        $expensesCdf = $expenses->sum(fn ($expense) => $toCdf($expense->amount, $expense->currency, $expense->exchange_rate));
        $dueCdf = $sales->sum(fn ($sale) => $toCdf($sale->due_amount, $sale->currency, $sale->exchange_rate));
        $grossMarginCdf = $sales->sum(function ($sale) use ($toCdf) {
            $margin = $sale->items->sum(fn ($item) => (float) $item->subtotal - ((float) $item->purchase_price_snapshot * $item->quantity));
            return $toCdf($margin - (float) $sale->discount, $sale->currency, $sale->exchange_rate);
        });

        $bestSellers = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sold_at', [$from, $to])
            ->where('sales.status', '<>', 'cancelled')
            ->select('sale_items.product_name', DB::raw('SUM(sale_items.quantity) as sold_qty'))
            ->groupBy('sale_items.product_name')->orderByDesc('sold_qty')->limit(8)->get();

        return view('reports.index', [
            'from' => $from, 'to' => $to, 'salesCount' => $sales->count(),
            'salesCdf' => $salesCdf, 'salesCollectedCdf' => $salesCollectedCdf,
            'debtReceiptsCdf' => $debtReceiptsCdf, 'externalIncomeCdf' => $externalIncomeCdf, 'refundsCdf' => $refundsCdf, 'adjustmentsCdf' => $adjustmentsCdf,
            'expensesCdf' => $expensesCdf, 'dueCdf' => $dueCdf,
            'cashFlowCdf' => $salesCollectedCdf + $debtReceiptsCdf + $externalIncomeCdf - $expensesCdf - $refundsCdf + $adjustmentsCdf - $expenseAdjustmentsCdf,
            'profitCdf' => $grossMarginCdf - $expensesCdf,
            'movements' => CashMovement::with(['user', 'cashRegister'])
                ->whereBetween('created_at', [$from, $to])->latest('created_at')->latest('id')->paginate(25)->withQueryString(),
            'closedRegisters' => CashRegister::with('user')->whereBetween('closed_at', [$from, $to])->latest('closed_at')->get(),
            'bestSellers' => $bestSellers,
        ]);
    }
}
