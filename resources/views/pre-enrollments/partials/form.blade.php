<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Nom eleve</label>
        <input type="text" name="student_last_name" value="{{ old('student_last_name', $item?->student_last_name) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Prenom eleve</label>
        <input type="text" name="student_first_name" value="{{ old('student_first_name', $item?->student_first_name) }}" class="form-control" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Sexe</label>
        <select name="gender" class="form-select">
            <option value="">-</option>
            <option value="M" @selected(old('gender', $item?->gender)==='M')>M</option>
            <option value="F" @selected(old('gender', $item?->gender)==='F')>F</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Naissance</label>
        <input type="date" name="birth_date" value="{{ old('birth_date', optional($item?->birth_date)->format('Y-m-d')) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Lieu naissance</label>
        <input type="text" name="birth_place" value="{{ old('birth_place', $item?->birth_place) }}" class="form-control">
    </div>
    <div class="col-md-8">
        <label class="form-label">Adresse</label>
        <input type="text" name="address" value="{{ old('address', $item?->address) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Responsable legal</label>
        <input type="text" name="guardian_name" value="{{ old('guardian_name', $item?->guardian_name) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Telephone responsable</label>
        <input type="text" name="guardian_phone" value="{{ old('guardian_phone', $item?->guardian_phone) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Email responsable</label>
        <input type="email" name="guardian_email" value="{{ old('guardian_email', $item?->guardian_email) }}" class="form-control">
    </div>
    <div class="col-md-4">
        <label class="form-label">Classe souhaitee</label>
        <select name="desired_class_id" class="form-select">
            <option value="">-</option>
            @foreach($classes as $classe)
                <option value="{{ $classe->id }}" @selected((string)old('desired_class_id', $item?->desired_class_id)===(string)$classe->id)>{{ $classe->nom }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-8">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $item?->notes) }}</textarea>
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <a href="{{ route('pre-enrollments.index') }}" class="btn btn-outline-secondary">Retour</a>
    <button class="btn btn-primary">Enregistrer</button>
</div>
