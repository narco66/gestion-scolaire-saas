@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h2 class="fw-bold mb-0">Dossier élève</h2>
            <div class="text-muted">#{{ $eleve->id }} – {{ $eleve->nom }} {{ $eleve->prenom }}</div>
        </div>
        <div class="col-auto d-flex gap-2">
            <a href="{{ route('eleves.edit', $eleve) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a>
            <form action="{{ route('eleves.destroy', $eleve) }}" method="POST" onsubmit="return confirm('Confirmer la suppression ?')">
                @csrf @method('DELETE')
                <button class="btn btn-danger"><i class="bi bi-trash"></i> Supprimer</button>
            </form>
        </div>
    </div>

    <!-- Fiche élève -->
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Informations principales</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <b>Nom :</b> {{ $eleve->nom }}
                        </li>
                        <li class="list-group-item">
                            <b>Prénom :</b> {{ $eleve->prenom }}
                        </li>
                        <li class="list-group-item">
                            <b>Date de naissance :</b> {{ \Carbon\Carbon::parse($eleve->date_naissance)->format('d/m/Y') }}
                        </li>
                        <li class="list-group-item">
                            <b>Classe :</b> <span class="badge bg-info">{{ $eleve->classe?->nom ?? 'Non assignée' }}</span>
                        </li>
                        <li class="list-group-item">
                            <b>Famille :</b> {{ $eleve->famille?->responsable_1 ?? '-' }}
                        </li>
                        <li class="list-group-item">
                            <b>Adresse :</b> {{ $eleve->adresse ?? '-' }}
                        </li>
                        <li class="list-group-item">
                            <b>État du dossier :</b>
                            <span class="badge bg-{{ $eleve->etat_dossier === 'inscrit' ? 'success' : 'secondary' }}">{{ ucfirst($eleve->etat_dossier) }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Onglets infos/absences/bulletins/factures -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="nav nav-tabs mb-3" id="eleveTabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#infos" role="tab">Historique</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#absences" role="tab">Absences</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#bulletins" role="tab">Bulletins</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#factures" role="tab">Factures</a></li>
                    </ul>
                    <div class="tab-content">
                        <!-- Historique -->
                        <div class="tab-pane fade show active" id="infos" role="tabpanel">
                            <h6 class="fw-semibold">Évaluations récentes</h6>
                            @if($eleve->evaluations->count())
                                <ul class="list-group mb-2">
                                    @foreach($eleve->evaluations->sortByDesc('date')->take(5) as $eval)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>{{ $eval->date }} – <b>{{ $eval->matiere }}</b> : <span class="text-primary">{{ $eval->note }}/20</span> ({{ $eval->type }})</span>
                                        @if($eval->commentaire)<span class="badge bg-light text-secondary">{{ $eval->commentaire }}</span>@endif
                                    </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="alert alert-light">Aucune évaluation enregistrée.</div>
                            @endif
                        </div>
                        <!-- Absences -->
                        <div class="tab-pane fade" id="absences" role="tabpanel">
                            <h6 class="fw-semibold">Absences</h6>
                            @if($eleve->absences->count())
                                <ul class="list-group mb-2">
                                    @foreach($eleve->absences->sortByDesc('date')->take(5) as $abs)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>{{ $abs->date }} – {{ $abs->motif ?? 'Absence non justifiée' }}</span>
                                        <span class="badge bg-{{ $abs->justifie ? 'success' : 'danger' }}">{{ $abs->justifie ? 'Justifiée' : 'Non justifiée' }}</span>
                                    </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="alert alert-light">Aucune absence enregistrée.</div>
                            @endif
                        </div>
                        <!-- Bulletins -->
                        <div class="tab-pane fade" id="bulletins" role="tabpanel">
                            <h6 class="fw-semibold">Bulletins</h6>
                            @if($eleve->bulletins->count())
                                <ul class="list-group mb-2">
                                    @foreach($eleve->bulletins->sortByDesc('periode')->take(5) as $bull)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>Période : {{ $bull->periode }} – Moyenne : <b>{{ $bull->moyenne ?? '-' }}/20</b></span>
                                        @can('view', $bull)
                                            <a href="{{ route('bulletins.exportPdf', $bull) }}" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                                        @else
                                            <span class="text-muted small">PDF indisponible</span>
                                        @endcan
                                    </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="alert alert-light">Aucun bulletin disponible.</div>
                            @endif
                        </div>
                        <!-- Factures -->
                        <div class="tab-pane fade" id="factures" role="tabpanel">
                            <h6 class="fw-semibold">Factures</h6>
                            @if($eleve->factures->count())
                                <ul class="list-group mb-2">
                                    @foreach($eleve->factures->sortByDesc('date_emission')->take(5) as $fact)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>Émise le {{ $fact->date_emission }} : <b>{{ number_format($fact->montant,0,',',' ') }} CFA</b> ({{ ucfirst($fact->statut) }})</span>
                                        <a href="{{ route('factures.show', $fact) }}" class="btn btn-outline-info btn-sm"><i class="bi bi-eye"></i></a>
                                    </li>
                                    @endforeach
                                </ul>
                            @else
                                <div class="alert alert-light">Aucune facture trouvée.</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div> <!-- row -->
</div>
@endsection
