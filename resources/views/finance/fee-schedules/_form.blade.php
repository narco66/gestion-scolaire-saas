@php($schedule = $feeSchedule ?? null)
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Categorie de frais</label>
        <select name="fee_category_id" class="form-select" required>
            <option value="">Selectionner...</option>
            @foreach($feeCategories as $category)
                <option value="{{ $category->id }}" @selected((int) old('fee_category_id', $schedule->fee_category_id ?? request('fee_category_id')) === (int) $category->id)>
                    {{ $category->code }} - {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('fee_category_id')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Frequence</label>
        <select name="billing_frequency" class="form-select" required>
            @foreach(['one_shot' => 'Unique', 'monthly' => 'Mensuel', 'trimester' => 'Trimestriel', 'annual' => 'Annuel'] as $value => $label)
                <option value="{{ $value }}" @selected(old('billing_frequency', $schedule->billing_frequency ?? 'one_shot') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('billing_frequency')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Montant (CFA)</label>
        <input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ old('amount', $schedule->amount ?? '') }}" required>
        @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label">Annee scolaire</label>
        <select name="school_year_id" class="form-select">
            <option value="">Toutes/Non specifiee</option>
            @foreach($schoolYears as $year)
                <option value="{{ $year->id }}" @selected((int) old('school_year_id', $schedule->school_year_id ?? 0) === (int) $year->id)>{{ $year->name }}</option>
            @endforeach
        </select>
        @error('school_year_id')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Periode academique</label>
        <select name="academic_period_id" class="form-select">
            <option value="">Toutes/Non specifiee</option>
            @foreach($academicPeriods as $period)
                <option value="{{ $period->id }}" @selected((int) old('academic_period_id', $schedule->academic_period_id ?? 0) === (int) $period->id)>{{ $period->name }}</option>
            @endforeach
        </select>
        @error('academic_period_id')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Classe</label>
        <select name="classe_id" class="form-select">
            <option value="">Toutes les classes</option>
            @foreach($classes as $classe)
                <option value="{{ $classe->id }}" @selected((int) old('classe_id', $schedule->classe_id ?? 0) === (int) $classe->id)>{{ $classe->nom }} ({{ $classe->niveau }})</option>
            @endforeach
        </select>
        @error('classe_id')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label">Effet a partir du</label>
        <input type="date" name="effective_from" class="form-control" value="{{ old('effective_from', optional($schedule->effective_from ?? null)->format('Y-m-d')) }}" required>
        @error('effective_from')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Effet jusqu'au</label>
        <input type="date" name="effective_to" class="form-control" value="{{ old('effective_to', optional($schedule->effective_to ?? null)->format('Y-m-d')) }}">
        @error('effective_to')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    @if($schedule)
    <div class="col-md-2">
        <label class="form-label">Version</label>
        <input type="number" name="version" class="form-control" value="{{ old('version', $schedule->version) }}" min="1">
        @error('version')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    @endif
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="is_active_schedule" name="is_active" value="1" @checked(old('is_active', $schedule->is_active ?? true))>
            <label class="form-check-label" for="is_active_schedule">Version active (desactive les autres du meme scope)</label>
        </div>
    </div>
</div>

