<?php

namespace App\Http\Controllers;

use App\Models\DeviceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DeviceSessionController extends Controller
{
    public function index(): View
    {
        return view('devices.index', [
            'devices' => DeviceSession::with('user')->latest('last_seen_at')->get(),
            'activeSince' => now()->subMinutes((int) config('session.lifetime', 120)),
        ]);
    }

    public function trust(DeviceSession $device): RedirectResponse
    {
        $device->update(['trusted_at' => now()]);
        return back()->with('success', 'Cet appareil est maintenant reconnu.');
    }

    public function reconnect(DeviceSession $device): RedirectResponse
    {
        $device->update(['trusted_at' => now(), 'revoked_at' => null]);
        return back()->with('success', 'Appareil reconnu et autorisé. S’il a déjà été déconnecté, son utilisateur devra se reconnecter.');
    }

    public function revoke(Request $request, DeviceSession $device): RedirectResponse
    {
        abort_if($device->session_id === $request->session()->getId(), 422, 'Vous ne pouvez pas déconnecter l’appareil que vous utilisez actuellement.');
        $device->update(['revoked_at' => now()]);

        if (config('session.driver') === 'database') {
            $table = config('session.table', 'sessions');
            if (Schema::hasTable($table)) DB::table($table)->where('id', $device->session_id)->delete();
        }

        return back()->with('success', 'Appareil déconnecté. La session ne pourra plus accéder à la boutique.');
    }
}
