<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View { return view('settings.edit', ['settings' => Setting::current()]); }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'default_usd_to_cdf_rate' => ['required', 'numeric', 'gt:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);
        Setting::current()->update($data);

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
