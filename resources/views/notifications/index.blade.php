@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Notifications</h2>
    <div class="card border-0 shadow-sm">
        <div class="list-group list-group-flush">
            @forelse($notifications as $notif)
            <div class="list-group-item d-flex justify-content-between align-items-center @if(!$notif->read_at) bg-light @endif">
                <div>
                    <i class="bi bi-{{ $notif->type_icon }}"></i>
                    {!! $notif->message !!}
                    <small class="text-muted d-block">{{ $notif->created_at->diffForHumans() }}</small>
                </div>
                <div>
                    @if(!$notif->read_at)
                    <form action="{{ route('notifications.markAsRead', $notif) }}" method="POST" class="d-inline">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary">Marquer comme lu</button>
                    </form>
                    @endif
                    <form action="{{ route('notifications.destroy', $notif) }}" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette notification ?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="list-group-item text-center text-muted">Aucune notification.</div>
            @endforelse
        </div>
        <div class="card-footer bg-white border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>{{ $notifications->total() }} notification(s)</div>
                <div>{{ $notifications->withQueryString()->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
