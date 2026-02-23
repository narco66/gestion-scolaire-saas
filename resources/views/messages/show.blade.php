@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Lire le message</h2>
        <a href="{{ route('messages.create', ['reply' => $message->id]) }}" class="btn btn-info"><i class="bi bi-reply"></i> Répondre</a>
    </div>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">{{ $message->objet }}</h5>
            <div class="mb-2 text-muted">
                De : <strong>{{ $message->expediteur?->name }}</strong>
                <span class="mx-3">|</span>
                À : <strong>{{ $message->destinataire?->name }}</strong>
                <span class="mx-3">|</span>
                Envoyé le : {{ \Carbon\Carbon::parse($message->created_at)->format('d/m/Y H:i') }}
            </div>
            <hr>
            <div style="white-space: pre-line;">{{ $message->contenu }}</div>
        </div>
    </div>
</div>
@endsection
