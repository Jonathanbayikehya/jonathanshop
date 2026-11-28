@extends('layouts.app')
@section('title', 'Appareils connectés · Jonathan Shop')
@section('content')
<div class="page-heading"><div><p class="eyebrow">SÉCURITÉ DES COMPTES</p><h1>Appareils connectés</h1><p class="muted">Vérifiez les sessions des utilisateurs, reconnaissez les appareils connus ou déconnectez une session inconnue.</p></div></div>
<section class="panel">
    <p class="privacy-note">Un appareil révoqué perdra son accès à la prochaine demande. Si la session a déjà été fermée, l’utilisateur devra se reconnecter après votre autorisation.</p>
    <div class="table-wrap"><table><thead><tr><th>Utilisateur</th><th>Appareil</th><th>Adresse IP</th><th>Dernière activité</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
    @forelse($devices as $device)
        @php($isCurrent = $device->session_id === request()->session()->getId())
        @php($isActive = !$device->revoked_at && $device->last_seen_at && $device->last_seen_at->gte($activeSince))
        <tr>
            <td><strong>{{ $device->user->name }}</strong><small class="block muted">{{ $device->user->role === 'admin' ? 'Administrateur' : 'Vendeur' }}</small></td>
            <td><strong>{{ $device->device_name }}</strong><small class="block muted">{{ $device->user_agent }}</small></td>
            <td>{{ $device->ip_address ?? '—' }}</td>
            <td>{{ $device->last_seen_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td>
                @if($device->revoked_at)<span class="badge badge-warn">Déconnecté par l’admin</span>
                @elseif($isActive)<span class="badge badge-good">Connecté</span>
                @else<span class="badge badge-muted">Session inactive</span>@endif
                <small class="block muted">{{ $device->trusted_at ? 'Appareil reconnu' : 'Appareil non reconnu' }}</small>
            </td>
            <td><div class="device-actions">
                @if(!$device->trusted_at)
                    <form method="post" action="{{ route('devices.trust', $device) }}">@csrf @method('PUT')<button class="button button-light button-small">Reconnaître</button></form>
                @endif
                @if($device->revoked_at && $device->trusted_at)
                    <form method="post" action="{{ route('devices.reconnect', $device) }}">@csrf @method('PUT')<button class="button button-primary button-small">Réautoriser</button></form>
                @elseif(!$device->revoked_at && !$isCurrent)
                    <form method="post" action="{{ route('devices.revoke', $device) }}" onsubmit="return confirm('Déconnecter cet appareil ?')">@csrf @method('DELETE')<button class="button button-danger button-small">Déconnecter</button></form>
                @elseif($isCurrent)<span class="muted">Appareil utilisé</span>@endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty-cell">Aucun appareil n’est encore enregistré. Les sessions apparaîtront après la première connexion de chaque utilisateur.</td></tr>
    @endforelse
    </tbody></table></div>
</section>
@endsection
