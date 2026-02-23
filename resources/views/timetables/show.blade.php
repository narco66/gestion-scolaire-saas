@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">{{ $timetable->name }}</h2>
            <small class="text-muted">
                {{ $timetable->schoolYear?->name ?? 'Sans annee' }} / {{ $timetable->academicPeriod?->name ?? 'Sans periode' }}
                · Statut: <strong>{{ strtoupper($timetable->status) }}</strong>
            </small>
            <div class="mt-2 d-flex gap-2 flex-wrap">
                @if($timetable->published_revision)
                    <span class="badge text-bg-light border">Revision publiee: R{{ $timetable->published_revision }}</span>
                @endif
                @if($timetable->basedOn)
                    <span class="badge text-bg-light border">Brouillon de #{{ $timetable->basedOn->id }}</span>
                @endif
                @if($timetable->supersededBy)
                    <span class="badge text-bg-light border">Remplace par #{{ $timetable->supersededBy->id }}</span>
                @endif
                <span class="badge text-bg-light border">Exceptions actives: {{ $timetable->exceptions_count ?? 0 }}</span>
                <span class="badge text-bg-light border">Remplacements actifs: {{ $timetable->replacements_count ?? 0 }}</span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('timetables.index') }}" class="btn btn-outline-secondary">Retour</a>
            @can('create', App\Models\Timetable::class)
                @if($timetable->status === 'published')
                    <form method="POST" action="{{ route('timetables.clone-draft', $timetable) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Cloner en brouillon</button>
                    </form>
                @endif
            @endcan
            <a href="{{ route('timetable-exceptions.index', ['timetable_id' => $timetable->id]) }}" class="btn btn-outline-primary">Exceptions</a>
            <a href="{{ route('timetable-replacements.index', ['timetable_id' => $timetable->id]) }}" class="btn btn-outline-primary">Remplacements</a>
            @can('publishTimetable', $timetable)
                @if($timetable->status !== 'published')
                    <form method="POST" action="{{ route('timetables.publish', $timetable) }}">
                        @csrf
                        <button type="submit" class="btn btn-success">Publier</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Ajouter une seance</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('timetable-entries.store', $timetable) }}">
                        @csrf
                        <input type="hidden" name="timetable_id" value="{{ $timetable->id }}">
                        <div class="mb-3">
                            <label class="form-label">Jour</label>
                            <select name="day_of_week" class="form-select" required>
                                @foreach([1=>'Lundi',2=>'Mardi',3=>'Mercredi',4=>'Jeudi',5=>'Vendredi',6=>'Samedi'] as $n=>$label)
                                    <option value="{{ $n }}" @selected(old('day_of_week') == $n)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Plage horaire</label>
                            <select name="time_slot_id" class="form-select">
                                <option value="">Libre</option>
                                @foreach($timeSlots as $slot)
                                    <option value="{{ $slot->id }}" @selected(old('time_slot_id') == $slot->id)>{{ $slot->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Debut</label>
                                <input type="time" name="start_time" value="{{ old('start_time') }}" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Fin</label>
                                <input type="time" name="end_time" value="{{ old('end_time') }}" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Classe</label>
                            <select name="classe_id" class="form-select" required>
                                <option value="">--</option>
                                @foreach($classes as $classe)
                                    <option value="{{ $classe->id }}" @selected(old('classe_id') == $classe->id)>{{ $classe->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Enseignant</label>
                            <select name="enseignant_id" class="form-select" required>
                                <option value="">--</option>
                                @foreach($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected(old('enseignant_id') == $teacher->id)>{{ trim($teacher->nom.' '.$teacher->prenom) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Salle</label>
                            <select name="salle_id" class="form-select" required>
                                <option value="">--</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}" @selected(old('salle_id') == $room->id)>{{ $room->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Matiere</label>
                            <select name="matiere_id" class="form-select">
                                <option value="">--</option>
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected(old('matiere_id') == $subject->id)>{{ $subject->nom }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Libelle (fallback)</label>
                            <input type="text" name="subject_label" value="{{ old('subject_label') }}" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary w-100" @if($timetable->status === 'published') disabled @endif>Ajouter</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Seances du planning</span>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('timetable-grids.classes', ['timetable_id' => $timetable->id]) }}">Vue Classe</a>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('timetable-grids.salles', ['timetable_id' => $timetable->id]) }}">Vue Salle</a>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('timetable-grids.enseignants', ['timetable_id' => $timetable->id]) }}">Vue Enseignant</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('timetable-exceptions.create', ['timetable_id' => $timetable->id]) }}">+ Exception</a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('timetable-replacements.create', ['timetable_id' => $timetable->id]) }}">+ Remplacement</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Jour</th>
                                <th>Heure</th>
                                <th>Matiere</th>
                                <th>Classe</th>
                                <th>Enseignant</th>
                                <th>Salle</th>
                                <th>Statut</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($entries as $entry)
                            <tr>
                                <td>{{ [1=>'Lundi',2=>'Mardi',3=>'Mercredi',4=>'Jeudi',5=>'Vendredi',6=>'Samedi',7=>'Dimanche'][$entry->day_of_week] ?? $entry->day_of_week }}</td>
                                <td>{{ substr($entry->start_time,0,5) }}-{{ substr($entry->end_time,0,5) }}</td>
                                <td>{{ $entry->matiere?->nom ?? $entry->subject_label }}</td>
                                <td>{{ $entry->classe?->nom }}</td>
                                <td>{{ trim(($entry->enseignant?->nom ?? '').' '.($entry->enseignant?->prenom ?? '')) }}</td>
                                <td>{{ $entry->salle?->nom }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $entry->status }}</span></td>
                                <td class="text-end">
                                    @can('delete', $entry)
                                    <form method="POST" action="{{ route('timetable-entries.destroy', $entry) }}" onsubmit="return confirm('Supprimer cette seance ?')" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" @if($timetable->status === 'published') disabled @endif>Supprimer</button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Aucune seance sur ce planning.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white fw-semibold">Versions recentes (snapshots)</div>
                @if(($recentVersions ?? collect())->count() >= 2)
                    <div class="card-body border-bottom py-2">
                        <a href="{{ route('timetables.versions.compare', ['timetable' => $timetable, 'left_version_id' => $recentVersions[1]->id, 'right_version_id' => $recentVersions[0]->id]) }}" class="btn btn-sm btn-outline-primary">
                            Comparer les 2 dernieres versions
                        </a>
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>V#</th>
                                <th>Evenement</th>
                                <th>Libelle</th>
                                <th>Par</th>
                                <th>Date</th>
                                <th class="text-end">Resume</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse(($recentVersions ?? collect()) as $version)
                            @php $snap = $version->snapshot['timetable'] ?? []; @endphp
                            <tr>
                                <td>{{ $version->version_no }}</td>
                                <td><code>{{ $version->event_type }}</code></td>
                                <td>{{ $version->label ?? '-' }}</td>
                                <td>{{ $version->creator?->email ?? 'systeme' }}</td>
                                <td>{{ $version->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-end small text-muted">
                                    {{ $snap['entry_count'] ?? 0 }} seance(s),
                                    {{ $snap['exception_count'] ?? 0 }} exception(s),
                                    {{ $snap['replacement_count'] ?? 0 }} remplacement(s)
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Aucune version enregistree.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
