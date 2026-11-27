<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\OperationAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        return view('expenses.index', [
            'expenses' => Expense::with(['cashRegister', 'user'])->latest('spent_at')->paginate(20),
            'register' => CashRegister::where('status', 'open')->latest('opened_at')->first(),
            'rate' => Setting::current()->default_usd_to_cdf_rate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:180'], 'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:CDF,USD'],
        ]);
        DB::transaction(function () use ($request, $data) {
            $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->firstOrFail();
            $column = $data['currency'] === 'USD' ? 'expected_usd' : 'expected_cdf';
            abort_if((float) $register->{$column} < (float) $data['amount'], 422, 'Le solde restant en '.$data['currency'].' est insuffisant pour cette dépense.');
            $rate = Setting::current()->default_usd_to_cdf_rate;
            $expense = Expense::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id, 'label' => $data['label'],
                'amount' => $data['amount'], 'currency' => $data['currency'], 'exchange_rate' => $rate, 'spent_at' => now(),
            ]);
            $register->decrement($column, $data['amount']);
            CashMovement::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'type' => 'expense', 'direction' => 'out', 'label' => $data['label'],
                'amount' => $data['amount'], 'currency' => $data['currency'], 'exchange_rate' => $rate,
                'source_type' => 'expense', 'source_id' => $expense->id,
            ]);
        });

        return back()->with('success', 'Dépense enregistrée.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:180'], 'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        DB::transaction(function () use ($request, $expense, $data) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();
            $this->authorizeEditableExpense($request, $expense);
            $movement = CashMovement::where('source_type', 'expense')->where('source_id', $expense->id)->lockForUpdate()->firstOrFail();
            $register = CashRegister::whereKey($expense->cash_register_id)->lockForUpdate()->firstOrFail();
            $before = ['label' => $expense->label, 'amount' => (float) $expense->amount, 'currency' => $expense->currency];
            $difference = round((float) $data['amount'] - (float) $expense->amount, 2);
            $column = $expense->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
            abort_if($difference > 0 && (float) $register->{$column} < $difference, 422, 'Le solde de la caisse ne permet pas cette correction.');
            $expense->update(['label' => $data['label'], 'amount' => $data['amount']]);
            $movement->update(['label' => $data['label'], 'amount' => $data['amount']]);
            if ($difference != 0.0) $register->decrement($column, $difference);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'expense', 'operation_id' => $expense->id,
                'action' => 'updated', 'summary' => 'Dépense corrigée : '.$data['label'],
                'reason' => $data['reason'], 'before_values' => $before,
                'after_values' => ['label' => $data['label'], 'amount' => (float) $data['amount'], 'currency' => $expense->currency],
            ]);
        });
        return back()->with('success', 'Dépense corrigée et modification enregistrée pour l’administrateur.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($request, $expense, $data) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();
            $this->authorizeEditableExpense($request, $expense);
            $movement = CashMovement::where('source_type', 'expense')->where('source_id', $expense->id)->lockForUpdate()->firstOrFail();
            $register = CashRegister::whereKey($expense->cash_register_id)->lockForUpdate()->firstOrFail();
            $before = ['label' => $expense->label, 'amount' => (float) $expense->amount, 'currency' => $expense->currency];
            $movement->update(['voided_at' => now(), 'voided_by' => $request->user()->id]);
            $column = $expense->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
            $register->increment($column, $expense->amount);
            CashMovement::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'type' => 'adjustment', 'direction' => 'in', 'label' => 'Annulation dépense : '.$expense->label,
                'amount' => $expense->amount, 'currency' => $expense->currency, 'exchange_rate' => $expense->exchange_rate,
                'source_type' => 'expense_void', 'source_id' => $movement->id,
            ]);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'expense', 'operation_id' => $expense->id,
                'action' => 'deleted', 'summary' => 'Dépense annulée : '.$expense->label,
                'reason' => $data['reason'], 'before_values' => $before, 'after_values' => ['annulee' => true],
            ]);
            $expense->update(['cancelled_at' => now()]);
        });
        return back()->with('success', 'Dépense annulée et conservée dans le journal.');
    }

    private function authorizeEditableExpense(Request $request, Expense $expense): void
    {
        abort_unless($request->user()->role === 'admin' || (int) $expense->user_id === (int) $request->user()->id, 403);
        abort_unless(!$expense->cancelled_at, 422, 'Cette dépense est déjà annulée.');
        abort_unless($expense->spent_at->isToday(), 422, 'Une dépense ne peut être corrigée que le jour de son enregistrement.');
        abort_unless(CashRegister::whereKey($expense->cash_register_id)->where('status', 'open')->exists(), 422, 'La session de caisse doit être ouverte pour corriger cette dépense.');
    }
}
