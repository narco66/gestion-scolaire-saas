@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Fiche bulletin</h2>
        <a href="{{ route('bulletins.edit', $bulletin) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item"><b>Eleve :</b> {{ $bulletin->eleve?->nom }} {{ $bulletin->eleve?->prenom }}</li>
                        <li class="list-group-item"><b>Classe :</b> {{ $bulletin->eleve?->classe?->nom }}</li>
                        <li class="list-group-item"><b>Periode :</b> {{ $bulletin->period?->name ?? $bulletin->periode }}</li>
                        <li class="list-group-item"><b>Moyenne :</b> <span class="badge bg-info">{{ $bulletin->moyenne ?? '-' }}/20</span></li>
                        <li class="list-group-item"><b>Rang :</b> {{ $ranking['rank'] ? $ranking['rank'].' / '.$ranking['total'] : '-' }}</li>
                        <li class="list-group-item"><b>Appreciations :</b> {{ $bulletin->appreciations ?? '-' }}</li>
                        <li class="list-group-item"><b>Signature :</b> {{ $bulletin->signature ?? '-' }}</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                @if($bulletin->pdf)
                    <a href="{{ asset($bulletin->pdf) }}" class="btn btn-outline-danger btn-sm" target="_blank">
                        <i class="bi bi-file-earmark-pdf"></i> Voir PDF
                    </a>
                @endif
                <a href="{{ route('bulletins.exportPdf', $bulletin) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-file-earmark-pdf"></i> PDF simple
                </a>
                <a href="{{ route('bulletins.exportPdfMinistere', $bulletin) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-award-fill me-1"></i>Bulletin officiel (ministère)
                </a>
                <a href="{{ route('bulletins.imprimer', $bulletin) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-printer"></i> Imprimer
                </a>
            </div>
            @if($bulletin->bulletin_uid)
            <div class="card border-0 bg-light rounded-3 p-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-shield-fill-check text-success"></i>
                    <span class="fw-semibold small">Document signé numériquement</span>
                </div>
                <div class="text-muted" style="font-size:.75rem;font-family:monospace;word-break:break-all;">
                    UID : {{ $bulletin->bulletin_uid }}
                </div>
                <a href="{{ route('bulletins.verify', ['uid' => $bulletin->bulletin_uid]) }}"
                   class="btn btn-outline-success btn-sm mt-2 rounded-3" target="_blank">
                    <i class="bi bi-qr-code me-1"></i>Page de vérification
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
