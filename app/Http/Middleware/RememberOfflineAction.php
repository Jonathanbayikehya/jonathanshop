<?php

namespace App\Http\Middleware;

use App\Models\OfflineActionReceipt;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RememberOfflineAction
{
    public function handle(Request $request, Closure $next): Response
    {
        $actionId = $request->header('X-Offline-Action-Id');
        if (!$actionId || !$request->user() || !in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        abort_unless(Str::isUuid($actionId), 400, 'Identifiant de synchronisation invalide.');
        abort_unless((string) $request->header('X-Offline-User-Id') === (string) $request->user()->id, 403, 'Cette action hors ligne appartient à un autre utilisateur.');

        $fingerprint = hash('sha256', json_encode([
            'method' => $request->method(), 'path' => $request->path(), 'input' => $request->except(['_token']),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return DB::transaction(function () use ($request, $next, $actionId, $fingerprint): Response {
            $record = OfflineActionReceipt::where('user_id', $request->user()->id)
                ->where('client_action_id', $actionId)->lockForUpdate()->first();

            if ($record) {
                abort_unless(hash_equals($record->request_hash, $fingerprint), 409, 'Cette action de synchronisation a déjà été enregistrée avec d’autres données.');
                abort_if($record->response_status === null, 409, 'Cette action est déjà en cours de synchronisation.');
                $headers = [];
                if ($record->response_location) $headers['Location'] = $record->response_location;
                return response($record->response_body ?? '', $record->response_status, $headers);
            }

            $record = OfflineActionReceipt::create([
                'user_id' => $request->user()->id,
                'client_action_id' => $actionId,
                'request_hash' => $fingerprint,
            ]);
            $response = $next($request);
            if ($response->getStatusCode() >= 400) {
                $record->delete();
                return $response;
            }

            $record->update([
                'response_status' => $response->getStatusCode(),
                'response_location' => $response->headers->get('Location'),
                'response_body' => $response->getContent(),
            ]);
            return $response;
        });
    }
}
