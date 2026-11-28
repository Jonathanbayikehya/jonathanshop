<?php

namespace App\Http\Middleware;

use App\Models\DeviceSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackDeviceSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$request->hasSession()) return $next($request);

        $sessionId = $request->session()->getId();
        $device = DeviceSession::where('session_id', $sessionId)->first();
        if ($device && (int) $device->user_id === (int) $user->id && $device->revoked_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['login' => 'Cette session a été déconnectée par l’administrateur.']);
        }

        $agent = (string) $request->userAgent();
        $sameUser = $device && (int) $device->user_id === (int) $user->id;
        if (!$sameUser || !$device->last_seen_at || $device->last_seen_at->lt(now()->subMinute()) || $device->ip_address !== $request->ip() || $device->user_agent !== $agent) {
            $deviceName = $this->deviceName($agent);
            DeviceSession::updateOrCreate(
                ['session_id' => $sessionId],
                [
                    'user_id' => $user->id,
                    'device_name' => $deviceName,
                    'user_agent' => mb_substr($agent, 0, 1000),
                    'ip_address' => $request->ip(),
                    'last_seen_at' => now(),
                    ...(!$sameUser ? ['trusted_at' => null, 'revoked_at' => null] : []),
                ],
            );
        }

        return $next($request);
    }

    private function deviceName(string $agent): string
    {
        $ua = strtolower($agent);
        $browser = match (true) {
            str_contains($ua, 'edg/') => 'Microsoft Edge',
            str_contains($ua, 'opr/') || str_contains($ua, 'opera') => 'Opera',
            str_contains($ua, 'firefox/') => 'Firefox',
            str_contains($ua, 'chrome/') || str_contains($ua, 'crios/') => 'Chrome',
            str_contains($ua, 'safari/') => 'Safari',
            default => 'Navigateur inconnu',
        };
        $platform = match (true) {
            str_contains($ua, 'iphone') || str_contains($ua, 'ipad') => 'iPhone / iPad',
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'mac os') || str_contains($ua, 'macintosh') => 'Mac',
            str_contains($ua, 'linux') => 'Linux',
            default => 'appareil inconnu',
        };

        return $browser.' sur '.$platform;
    }
}
