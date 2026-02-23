@php($isEdit = isset($feeCategory))
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Code</label>
        <input type="text" name="code" class="form-control" value="{{ old('code', $feeCategory->code ?? '') }}" required maxlength="40">
        @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Nom</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $feeCategory->name ?? '') }}" required maxlength="120">
        @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Type</label>
        <select name="kind" class="form-select" required>
            @foreach(['frais_scolaires' => 'Frais scolaires', 'frais_examens' => 'Frais examens', 'frais_particuliers' => 'Frais particuliers'] as $value => $label)
                <option value="{{ $value }}" @selected(old('kind', $feeCategory->kind ?? 'frais_scolaires') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('kind')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" value="{{ old('description', $feeCategory->description ?? '') }}">
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $feeCategory->is_active ?? true))>
            <label class="form-check-label" for="is_active">Categorie active</label>
        </div>
    </div>
</div>

