<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\OperationAudit;
use App\Models\DebtPayment;
use App\Models\Expense;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function index(): View
    {
        $register = CashRegister::where('status', 'open')->latest('opened_at')->first();
        $ledgerRegister = $register ?? CashRegister::latest('opened_at')->first();

        return view('cash.index', [
            'register' => $register,
            'ledgerRegister' => $ledgerRegister,
            'movements' => $ledgerRegister?->movements()->with('user')->latest('created_at')->latest('id')->get() ?? collect(),
            'history' => CashRegister::with('user')->latest('opened_at')->paginate(15),
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        if (CashRegister::where('status', 'open')->exists()) {
            return back()->with('success', 'La caisse est déjà ouverte.');
        }
        $data = $request->validate([
            'opening_cdf' => ['required', 'numeric', 'min:0'],
            'opening_usd' => ['required', 'numeric', 'min:0'],
        ]);
        try {
            DB::transaction(function () use ($request, $data) {
                $register = CashRegister::create([
                'user_id' => $request->user()->id, 'opening_cdf' => $data['opening_cdf'],
                'opening_usd' => $data['opening_usd'], 'expected_cdf' => $data['opening_cdf'],
                'expected_usd' => $data['opening_usd'], 'status' => 'open', 'open_lock' => 1, 'opened_at' => now(),
                ]);
                $rate = (float) \App\Models\Setting::current()->default_usd_to_cdf_rate;
                foreach ([['CDF', (float) $data['opening_cdf']], ['USD', (float) $data['opening_usd']]] as [$currency, $amount]) {
                    if ($amount <= 0) continue;
                    CashMovement::create([
                        'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                        'type' => 'opening', 'direction' => 'in', 'label' => 'Fond initial',
                        'amount' => $amount, 'currency' => $currency, 'exchange_rate' => $rate,
                        'source_type' => 'cash_register', 'source_id' => $register->id,
                    ]);
                }
            });
        } catch (QueryException) {
            return back()->withErrors(['cash' => 'Une caisse est déjà ouverte.']);
        }

        return back()->with('success', 'Caisse ouverte.');
    }

    public function close(Request $request, CashRegister $cashRegister): RedirectResponse
    {
        abort_unless($cashRegister->status === 'open', 422, 'Cette caisse est déjà clôturée.');
        $data = $request->validate(['actual_cdf' => ['required', 'numeric', 'min:0'], 'actual_usd' => ['required', 'numeric', 'min:0']]);

        DB::transaction(function () use ($request, $cashRegister, $data) {
            $register = CashRegister::whereKey($cashRegister->id)->lockForUpdate()->firstOrFail();
            abort_unless($register->status === 'open', 422, 'Cette caisse est déjà clôturée.');
            $cdfIn = $register->movements()->where('currency', 'CDF')->where('direction', 'in')->sum('amount');
            $cdfOut = $register->movements()->where('currency', 'CDF')->where('direction', 'out')->sum('amount');
            $usdIn = $register->movements()->where('currency', 'USD')->where('direction', 'in')->sum('amount');
            $usdOut = $register->movements()->where('currency', 'USD')->where('direction', 'out')->sum('amount');
            $expectedCdf = (float) $cdfIn - (float) $cdfOut;
            $expectedUsd = (float) $usdIn - (float) $usdOut;
            $before = ['status' => $register->status, 'expected_cdf' => $expectedCdf, 'expected_usd' => $expectedUsd];
            $register->update([
                'expected_cdf' => $expectedCdf, 'expected_usd' => $expectedUsd,
                'actual_cdf' => $data['actual_cdf'], 'actual_usd' => $data['actual_usd'],
                'status' => 'closed', 'open_lock' => null, 'closed_at' => now(),
            ]);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'cash_register', 'operation_id' => $register->id,
                'action' => 'closed', 'summary' => 'Clôture de la caisse #'.$register->id,
                'before_values' => $before,
                'after_values' => ['status' => 'closed', 'expected_cdf' => $expectedCdf, 'expected_usd' => $expectedUsd, 'actual_cdf' => $data['actual_cdf'], 'actual_usd' => $data['actual_usd']],
            ]);
        });

        return back()->with('success', 'Caisse clôturée et soldes enregistrés.');
    }

    public function income(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'in:CDF,USD'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $register = CashRegister::where('status', 'open')->latest('opened_at')->lockForUpdate()->firstOrFail();
            $rate = (float) \App\Models\Setting::current()->default_usd_to_cdf_rate;
            CashMovement::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'type' => 'income', 'direction' => 'in', 'label' => $data['label'],
                'amount' => $data['amount'], 'currency' => $data['currency'], 'exchange_rate' => $rate,
                'source_type' => 'manual_income',
            ]);
            $register->increment($data['currency'] === 'USD' ? 'expected_usd' : 'expected_cdf', $data['amount']);
        });

        return back()->with('success', 'Recette ajoutée à la caisse.');
    }

    public function updateIncome(Request $request, CashMovement $movement): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:180'], 'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        DB::transaction(function () use ($request, $movement, $data) {
            $locked = CashMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();
            $this->authorizeEditableIncome($request, $locked);
            $before = ['label' => $locked->label, 'amount' => (float) $locked->amount, 'currency' => $locked->currency];
            $difference = round((float) $data['amount'] - (float) $locked->amount, 2);
            $register = CashRegister::whereKey($locked->cash_register_id)->lockForUpdate()->firstOrFail();
            $column = $locked->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
            abort_if($difference < 0 && (float) $register->{$column} < abs($difference), 422, 'Le solde de la caisse ne permet pas cette correction.');
            $locked->update(['label' => $data['label'], 'amount' => $data['amount']]);
            if ($difference != 0.0) $register->increment($column, $difference);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'cash_income', 'operation_id' => $locked->id,
                'action' => 'updated', 'summary' => 'Recette de caisse corrigée : '.$data['label'],
                'reason' => $data['reason'], 'before_values' => $before,
                'after_values' => ['label' => $data['label'], 'amount' => (float) $data['amount'], 'currency' => $locked->currency],
            ]);
        });
        return back()->with('success', 'Recette corrigée. La modification est visible dans le journal administrateur.');
    }

    public function deleteIncome(Request $request, CashMovement $movement): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($request, $movement, $data) {
            $locked = CashMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();
            $this->authorizeEditableIncome($request, $locked);
            $register = CashRegister::whereKey($locked->cash_register_id)->lockForUpdate()->firstOrFail();
            $column = $locked->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
            abort_if((float) $register->{$column} < (float) $locked->amount, 422, 'Le solde de la caisse ne permet pas d’annuler cette recette.');
            $before = ['label' => $locked->label, 'amount' => (float) $locked->amount, 'currency' => $locked->currency];
            $locked->update(['voided_at' => now(), 'voided_by' => $request->user()->id]);
            $register->decrement($column, $locked->amount);
            CashMovement::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'type' => 'adjustment', 'direction' => 'out', 'label' => 'Annulation recette : '.$locked->label,
                'amount' => $locked->amount, 'currency' => $locked->currency, 'exchange_rate' => $locked->exchange_rate,
                'source_type' => 'cash_movement_void', 'source_id' => $locked->id,
            ]);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'cash_income', 'operation_id' => $locked->id,
                'action' => 'deleted', 'summary' => 'Recette annulée : '.$locked->label,
                'reason' => $data['reason'], 'before_values' => $before, 'after_values' => ['annulee' => true],
            ]);
        });
        return back()->with('success', 'Recette annulée et conservée dans le journal.');
    }

    public function deleteDebtPayment(Request $request, CashMovement $movement): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($request, $movement, $data) {
            $locked = CashMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->type === 'debt_payment' && $locked->source_type === 'debt_payment' && !$locked->voided_at, 422, 'Ce règlement ne peut pas être annulé ici.');
            abort_unless($request->user()->role === 'admin' || (int) $locked->user_id === (int) $request->user()->id, 403);
            abort_unless($locked->created_at->isToday(), 422, 'Un règlement ne peut être annulé que le jour de son enregistrement.');
            $register = CashRegister::whereKey($locked->cash_register_id)->where('status', 'open')->lockForUpdate()->first();
            abort_unless($register, 422, 'La session de caisse doit être ouverte pour annuler ce règlement.');
            $payment = DebtPayment::whereKey($locked->source_id)->lockForUpdate()->firstOrFail();
            abort_if($payment->voided_at, 422, 'Ce règlement est déjà annulé.');
            $sale = Sale::whereKey($payment->sale_id)->lockForUpdate()->firstOrFail();
            abort_if($sale->status === 'cancelled', 422, 'La vente a été annulée; ce règlement ne peut plus être retiré séparément.');
            abort_if((float) $sale->paid_amount < (float) $payment->applied_amount, 422, 'Le solde de la vente a changé; ce règlement ne peut pas être annulé automatiquement.');
            $column = $locked->currency === 'USD' ? 'expected_usd' : 'expected_cdf';
            abort_if((float) $register->{$column} < (float) $locked->amount, 422, 'Le solde de la caisse ne permet pas de rembourser ce règlement.');
            $before = [
                'payment' => ['amount' => (float) $payment->amount_paid, 'applied_amount' => (float) $payment->applied_amount, 'currency' => $payment->currency],
                'sale' => ['paid_amount' => (float) $sale->paid_amount, 'due_amount' => (float) $sale->due_amount, 'status' => $sale->status],
            ];
            $sale->paid_amount = round((float) $sale->paid_amount - (float) $payment->applied_amount, 2);
            $sale->due_amount = round((float) $sale->due_amount + (float) $payment->applied_amount, 2);
            $sale->status = $sale->due_amount > 0 ? 'credit' : 'paid';
            $sale->save();
            $payment->update(['voided_at' => now(), 'voided_by' => $request->user()->id]);
            $locked->update(['voided_at' => now(), 'voided_by' => $request->user()->id]);
            $register->decrement($column, $locked->amount);
            CashMovement::create([
                'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                'type' => 'adjustment', 'direction' => 'out', 'label' => 'Annulation règlement dette · vente #'.$sale->id,
                'amount' => $locked->amount, 'currency' => $locked->currency, 'exchange_rate' => $locked->exchange_rate,
                'source_type' => 'cash_movement_void', 'source_id' => $locked->id,
            ]);
            OperationAudit::create([
                'user_id' => $request->user()->id, 'operation_type' => 'debt_payment', 'operation_id' => $payment->id,
                'action' => 'deleted', 'summary' => 'Règlement de dette annulé pour la vente #'.$sale->id,
                'reason' => $data['reason'], 'before_values' => $before,
                'after_values' => ['payment_cancelled' => true, 'sale_paid_amount' => (float) $sale->paid_amount, 'sale_due_amount' => (float) $sale->due_amount],
            ]);
        });
        return back()->with('success', 'Règlement annulé, dette rétablie et action enregistrée pour l’administrateur.');
    }

    public function reopen(Request $request, CashRegister $cashRegister): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        try {
            DB::transaction(function () use ($request, $cashRegister, $data) {
                $register = CashRegister::whereKey($cashRegister->id)->lockForUpdate()->firstOrFail();
                abort_unless($register->status === 'closed' && $register->closed_at?->isToday(), 422, 'Seule une clôture effectuée aujourd’hui peut être annulée.');
                abort_if(CashRegister::where('status', 'open')->where('id', '<>', $register->id)->exists(), 422, 'Clôturez d’abord l’autre caisse ouverte.');
                $before = ['status' => $register->status, 'closed_at' => $register->closed_at?->toDateTimeString(), 'actual_cdf' => (float) $register->actual_cdf, 'actual_usd' => (float) $register->actual_usd];
                $register->update(['status' => 'open', 'open_lock' => 1, 'closed_at' => null, 'actual_cdf' => null, 'actual_usd' => null]);
                OperationAudit::create([
                    'user_id' => $request->user()->id, 'operation_type' => 'cash_register', 'operation_id' => $register->id,
                    'action' => 'reopened', 'summary' => 'Clôture annulée pour la caisse #'.$register->id,
                    'reason' => $data['reason'], 'before_values' => $before,
                    'after_values' => ['status' => 'open', 'expected_cdf' => (float) $register->expected_cdf, 'expected_usd' => (float) $register->expected_usd],
                ]);
            });
        } catch (QueryException) {
            return back()->withErrors(['cash' => 'Une autre caisse est déjà ouverte.']);
        }
        return back()->with('success', 'Clôture annulée. La caisse est rouverte et cette action est enregistrée.');
    }

    private function authorizeEditableIncome(Request $request, CashMovement $movement): void
    {
        abort_unless($movement->type === 'income' && $movement->source_type === 'manual_income' && !$movement->voided_at, 422, 'Cette entrée de caisse ne peut pas être modifiée ici.');
        abort_unless($request->user()->role === 'admin' || (int) $movement->user_id === (int) $request->user()->id, 403);
        abort_unless($movement->created_at->isToday(), 422, 'Une recette ne peut être corrigée que le jour de son enregistrement.');
        abort_unless(CashRegister::whereKey($movement->cash_register_id)->where('status', 'open')->exists(), 422, 'La session de caisse doit être ouverte pour corriger cette recette.');
    }
}
