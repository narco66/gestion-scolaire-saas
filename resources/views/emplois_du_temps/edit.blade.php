@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier le créneau d’emploi du temps</h2>
        <a href="{{ route('emplois-du-temps.show', $emploi) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Fiche créneau</a>
    </div>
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
    <form method="POST" action="{{ route('emplois-du-temps.update', $emploi) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Classe *</label>
                <select name="classe_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($classes as $classe)
                        <option value="{{ $classe->id }}" @if(old('classe_id', $emploi->classe_id) == $classe->id) selected @endif>{{ $classe->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Jour *</label>
                <select name="jour" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach(['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'] as $jour)
                        <option value="{{ $jour }}" @if(old('jour', $emploi->jour) == $jour) selected @endif>{{ $jour }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Heure début *</label>
                <input type="time" id="heure_debut" name="heure_debut" value="{{ old('heure_debut', $emploi->heure_debut) }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Heure fin *</label>
                <input type="time" id="heure_fin" name="heure_fin" value="{{ old('heure_fin', $emploi->heure_fin) }}" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Matière *</label>
                @php $selectedMatiere = old('matiere', $emploi->matiere); @endphp
                @if($matieres->isNotEmpty())
                    <select name="matiere" class="form-select" required>
                        <option value="">-- Selectionner --</option>
                        @foreach($matieres as $matiere)
                            <option value="{{ $matiere->nom }}" @selected($selectedMatiere === $matiere->nom)>{{ $matiere->nom }}</option>
                        @endforeach
                        @if($selectedMatiere && ! $matieres->contains(fn ($m) => $m->nom === $selectedMatiere))
                            <option value="{{ $selectedMatiere }}" selected>{{ $selectedMatiere }} (valeur existante)</option>
                        @endif
                    </select>
                @else
                    <input type="text" name="matiere" value="{{ old('matiere', $emploi->matiere) }}" class="form-control" required>
                    <div class="form-text text-warning">Aucune matiere disponible dans la table `matieres` pour ce tenant.</div>
                @endif
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Enseignant *</label>
                <select name="enseignant_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($enseignants as $enseignant)
                        <option value="{{ $enseignant->id }}" @if(old('enseignant_id', $emploi->enseignant_id) == $enseignant->id) selected @endif>{{ trim(($enseignant->nom ?? '').' '.($enseignant->prenom ?? '')) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Salle *</label>
                <select name="salle_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    @foreach($salles as $salle)
                        <option value="{{ $salle->id }}" @if(old('salle_id', $emploi->salle_id) == $salle->id) selected @endif>{{ $salle->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Remarques</label>
                <input type="text" name="remarques" value="{{ old('remarques', $emploi->remarques) }}" class="form-control">
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const start = document.getElementById('heure_debut');
    const end = document.getElementById('heure_fin');
    if (!start || !end) return;

    function syncEndValidation() {
        if (start.value) {
            end.min = start.value;
        } else {
            end.removeAttribute('min');
        }
        if (start.value && end.value && end.value <= start.value) {
            end.setCustomValidity("L'heure de fin doit etre strictement superieure a l'heure de debut.");
        } else {
            end.setCustomValidity('');
        }
    }

    function addOneHour(timeValue) {
        if (!timeValue || !timeValue.includes(':')) return '';
        const [h, m] = timeValue.split(':').map(Number);
        if (Number.isNaN(h) || Number.isNaN(m)) return '';
        const minutes = (h * 60 + m + 60) % (24 * 60);
        const hh = String(Math.floor(minutes / 60)).padStart(2, '0');
        const mm = String(minutes % 60).padStart(2, '0');
        return `${hh}:${mm}`;
    }

    start.addEventListener('input', function () {
        if (start.value && (!end.value || end.value <= start.value)) {
            end.value = addOneHour(start.value);
        }
        syncEndValidation();
    });
    end.addEventListener('input', syncEndValidation);
    syncEndValidation();
});
</script>
@endpush
