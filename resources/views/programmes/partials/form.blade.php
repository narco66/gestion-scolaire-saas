<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Matiere</label>
        <input type="text" name="matiere" value="{{ old('matiere', $programme->matiere ?? '') }}" class="form-control @error('matiere') is-invalid @enderror" required>
        @error('matiere')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Niveau</label>
        <input type="text" name="niveau" value="{{ old('niveau', $programme->niveau ?? '') }}" class="form-control @error('niveau') is-invalid @enderror" required>
        @error('niveau')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Annee</label>
        <input type="text" name="annee" value="{{ old('annee', $programme->annee ?? '') }}" class="form-control @error('annee') is-invalid @enderror" required>
        @error('annee')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Progression</label>
        <textarea name="progression" rows="3" class="form-control @error('progression') is-invalid @enderror">{{ old('progression', $programme->progression ?? '') }}</textarea>
        @error('progression')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Date debut</label>
        <input type="date" name="date_debut" value="{{ old('date_debut', $programme->date_debut ?? '') }}" class="form-control @error('date_debut') is-invalid @enderror">
        @error('date_debut')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Date fin</label>
        <input type="date" name="date_fin" value="{{ old('date_fin', $programme->date_fin ?? '') }}" class="form-control @error('date_fin') is-invalid @enderror">
        @error('date_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

