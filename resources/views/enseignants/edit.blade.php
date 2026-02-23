@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4"><i class="bi bi-person-badge"></i> Modifier un enseignant</h2>

    @if($errors->any())
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> Merci de corriger les erreurs ci-dessous.</div>
    @endif

    @php
        $selectedMatieres = collect(old('matieres', $enseignant->matieres->pluck('id')->toArray()));
        if ($selectedMatieres->isEmpty() && !empty($enseignant->matiere)) {
            $legacy = mb_strtolower(trim((string) $enseignant->matiere));
            $selectedMatieres = collect($matieres ?? [])->filter(function ($m) use ($legacy) {
                return $legacy !== '' && (
                    mb_strtolower((string) $m->nom) === $legacy ||
                    mb_strtolower((string) ($m->code ?? '')) === $legacy
                );
            })->pluck('id');
        }
        $selectedClasses = collect(old('classes', $enseignant->classes->pluck('id')->toArray()));
    @endphp

    <form action="{{ route('enseignants.update', $enseignant) }}" method="POST" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" class="form-control @error('nom') is-invalid @enderror" value="{{ old('nom', $enseignant->nom) }}" required>
                @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Prenom</label>
                <input type="text" name="prenom" class="form-control @error('prenom') is-invalid @enderror" value="{{ old('prenom', $enseignant->prenom) }}">
                @error('prenom')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $enseignant->email) }}">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Telephone</label>
                <input type="text" name="telephone" class="form-control @error('telephone') is-invalid @enderror" value="{{ old('telephone', $enseignant->telephone) }}">
                @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Matiere(s) enseignee(s)</label>
                <select name="matieres[]" class="form-select @error('matieres') is-invalid @enderror" multiple>
                    @foreach(($matieres ?? collect()) as $matiere)
                        <option value="{{ $matiere->id }}" @selected($selectedMatieres->contains($matiere->id))>
                            {{ $matiere->nom }}
                        </option>
                    @endforeach
                </select>
                @if(($matieres ?? collect())->isEmpty())
                    <div class="form-text text-warning">Aucune matiere disponible pour ce tenant. Verifiez les matieres et leur tenant_id.</div>
                @elseif($selectedMatieres->isEmpty() && !empty($enseignant->matiere))
                    <div class="form-text text-muted">Valeur legacy detectee: "{{ $enseignant->matiere }}" (aucune correspondance exacte trouvee).</div>
                @endif
                @error('matieres')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Classe(s) attribuee(s)</label>
                <select name="classes[]" class="form-select @error('classes') is-invalid @enderror" multiple>
                    @foreach(($classes ?? collect()) as $classe)
                        <option value="{{ $classe->id }}" @selected($selectedClasses->contains($classe->id))>
                            {{ $classe->nom }}
                        </option>
                    @endforeach
                </select>
                @error('classes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('enseignants.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Mettre a jour</button>
        </div>
    </form>
</div>
@endsection

