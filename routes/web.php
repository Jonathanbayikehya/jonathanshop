<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [\App\Http\Controllers\AuthController::class, 'show'])->name('login');
    Route::post('/connexion', [\App\Http\Controllers\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
});
Route::post('/deconnexion', [\App\Http\Controllers\AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'track.device', \App\Http\Middleware\EnsureDailyCashRegister::class, 'offline.action'])->group(function () {
    Route::get('/', \App\Http\Controllers\DashboardController::class)->name('dashboard');
    Route::get('/articles', [\App\Http\Controllers\ProductController::class, 'index'])->name('products.index');
    Route::post('/categories', [\App\Http\Controllers\CategoryController::class, 'store'])->middleware('role:admin')->name('categories.store');
    Route::post('/articles', [\App\Http\Controllers\ProductController::class, 'store'])->middleware('role:admin')->name('products.store');
    Route::post('/articles/approvisionnements', [\App\Http\Controllers\ProductController::class, 'restockSelected'])->middleware('role:admin')->name('products.restock-selected');
    Route::put('/articles/{product}', [\App\Http\Controllers\ProductController::class, 'update'])->middleware('role:admin')->name('products.update');
    Route::post('/articles/{product}/approvisionner', [\App\Http\Controllers\ProductController::class, 'restock'])->middleware('role:admin')->name('products.restock');
    Route::delete('/articles/{product}', [\App\Http\Controllers\ProductController::class, 'destroy'])->middleware('role:admin')->name('products.destroy');

    Route::get('/ventes/nouvelle', [\App\Http\Controllers\PosController::class, 'create'])->name('sales.create');
    Route::get('/ventes', [\App\Http\Controllers\PosController::class, 'history'])->name('sales.index');
    Route::post('/ventes', [\App\Http\Controllers\PosController::class, 'store'])->name('sales.store');
    Route::get('/ventes/{sale}/modifier', [\App\Http\Controllers\PosController::class, 'edit'])->name('sales.edit');
    Route::put('/ventes/{sale}', [\App\Http\Controllers\PosController::class, 'updateSale'])->name('sales.update');
    Route::post('/ventes/{sale}/annuler', [\App\Http\Controllers\PosController::class, 'cancelSale'])->name('sales.cancel');
    Route::get('/ventes/{sale}/recu', [\App\Http\Controllers\PosController::class, 'receipt'])->name('sales.receipt');
    Route::get('/credits', [\App\Http\Controllers\PosController::class, 'credits'])->name('credits.index');
    Route::post('/credits/{sale}/reglements', [\App\Http\Controllers\PosController::class, 'payDebt'])->name('credits.pay');

    Route::get('/caisse', [\App\Http\Controllers\CashRegisterController::class, 'index'])->name('cash.index');
    Route::post('/caisse/ouverture', [\App\Http\Controllers\CashRegisterController::class, 'open'])->name('cash.open');
    Route::post('/caisse/recettes', [\App\Http\Controllers\CashRegisterController::class, 'income'])->name('cash.income');
    Route::post('/caisse/{cashRegister}/cloture', [\App\Http\Controllers\CashRegisterController::class, 'close'])->name('cash.close');
    Route::put('/caisse/{cashRegister}/reouvrir', [\App\Http\Controllers\CashRegisterController::class, 'reopen'])->middleware('role:admin')->name('cash.reopen');
    Route::put('/caisse/recettes/{movement}', [\App\Http\Controllers\CashRegisterController::class, 'updateIncome'])->name('cash.income.update');
    Route::delete('/caisse/recettes/{movement}', [\App\Http\Controllers\CashRegisterController::class, 'deleteIncome'])->name('cash.income.delete');
    Route::delete('/caisse/reglements/{movement}', [\App\Http\Controllers\CashRegisterController::class, 'deleteDebtPayment'])->name('cash.debt-payment.delete');
    Route::get('/depenses', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/depenses', [\App\Http\Controllers\ExpenseController::class, 'store'])->name('expenses.store');
    Route::put('/depenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/depenses/{expense}', [\App\Http\Controllers\ExpenseController::class, 'destroy'])->name('expenses.destroy');
    Route::get('/mon-compte', [\App\Http\Controllers\UserController::class, 'account'])->name('account.edit');
    Route::put('/mon-compte', [\App\Http\Controllers\UserController::class, 'updateAccount'])->name('account.update');
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/appareils', [\App\Http\Controllers\DeviceSessionController::class, 'index'])->name('devices.index');
        Route::put('/admin/appareils/{device}/reconnaitre', [\App\Http\Controllers\DeviceSessionController::class, 'trust'])->name('devices.trust');
        Route::put('/admin/appareils/{device}/reconnecter', [\App\Http\Controllers\DeviceSessionController::class, 'reconnect'])->name('devices.reconnect');
        Route::delete('/admin/appareils/{device}', [\App\Http\Controllers\DeviceSessionController::class, 'revoke'])->name('devices.revoke');
        Route::get('/rapports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
        Route::get('/admin/modifications-ventes', [\App\Http\Controllers\SaleEditAuditController::class, 'index'])->name('sales.edits.index');
        Route::get('/admin/journal-operations', [\App\Http\Controllers\OperationAuditController::class, 'index'])->name('operations.audit.index');
        Route::get('/parametres', [\App\Http\Controllers\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/parametres', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
        Route::get('/utilisateurs', [\App\Http\Controllers\UserController::class, 'index'])->name('users.index');
        Route::post('/utilisateurs', [\App\Http\Controllers\UserController::class, 'store'])->name('users.store');
        Route::put('/utilisateurs/{user}', [\App\Http\Controllers\UserController::class, 'update'])->name('users.update');
    });
});
