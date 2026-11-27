<?php

namespace App\Http\Middleware;

use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\OperationAudit;
use App\Models\Setting;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureDailyCashRegister
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            try {
                DB::transaction(function () use ($request) {
                    if (CashRegister::where('status', 'open')->exists()) return;

                    $previous = CashRegister::where('status', 'closed')
                        ->whereNotNull('closed_at')->latest('closed_at')->lockForUpdate()->first();
                    if (!$previous || $previous->closed_at->isToday()) return;

                    $openingCdf = (float) ($previous->actual_cdf ?? $previous->expected_cdf);
                    $openingUsd = (float) ($previous->actual_usd ?? $previous->expected_usd);
                    $register = CashRegister::create([
                        'user_id' => $request->user()->id,
                        'opening_cdf' => $openingCdf, 'opening_usd' => $openingUsd,
                        'expected_cdf' => $openingCdf, 'expected_usd' => $openingUsd,
                        'status' => 'open', 'open_lock' => 1, 'opened_at' => now(),
                    ]);
                    $rate = (float) Setting::current()->default_usd_to_cdf_rate;
                    foreach ([['CDF', $openingCdf], ['USD', $openingUsd]] as [$currency, $amount]) {
                        if ($amount <= 0) continue;
                        CashMovement::create([
                            'cash_register_id' => $register->id, 'user_id' => $request->user()->id,
                            'type' => 'opening', 'direction' => 'in', 'label' => 'Solde reporté de la clôture précédente',
                            'amount' => $amount, 'currency' => $currency, 'exchange_rate' => $rate,
                            'source_type' => 'cash_register', 'source_id' => $register->id,
                        ]);
                    }
                    OperationAudit::create([
                        'user_id' => $request->user()->id, 'operation_type' => 'cash_register',
                        'operation_id' => $register->id, 'action' => 'auto_opened',
                        'summary' => 'Ouverture automatique de la caisse #'.$register->id,
                        'before_values' => ['previous_register_id' => $previous->id, 'closed_cdf' => $openingCdf, 'closed_usd' => $openingUsd],
                        'after_values' => ['status' => 'open', 'opening_cdf' => $openingCdf, 'opening_usd' => $openingUsd],
                    ]);
                    $request->session()->flash('cash_auto_opened', 'La caisse du jour a été ouverte automatiquement avec les montants comptés à la dernière clôture.');
                });
            } catch (QueryException $exception) {
                if (!CashRegister::where('status', 'open')->exists()) throw $exception;
            }
        }

        return $next($request);
    }
}
