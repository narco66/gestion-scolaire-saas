@extends('layouts.app')

@section('title', 'Nouvelle période financière')

@push('styles')
<style>
    :root { --radius:14px; --shadow:0 4px 24px rgba(35,46,71,.10); }
    .form-card { border:none;border-radius:var(--radius);box-shadow:var(--shadow); }
    .section-title { font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#6c757d;border-bottom:2px solid #e9ecef;padding-bottom:.5rem;margin-bottom:1.25rem; }
    .scope-option { border:2px solid #e9ecef;border-radius:12px;padding:1rem;cursor:pointer;transition:border-color .18s,background .18s; }
    .scope-option:hover { border-color:#6f42c1;background:rgba(111,66,193,.04); }
    input[type="radio"]:checked + .scope-option { border-color:#6f42c1;background:rgba(111,66,193,.06); }
    .scope-icon { width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.3rem; }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">

    {{-- Page Header --}}
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-secondary rounded-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Nouvelle période financière</h4>
            <p class="text-muted small mb-0">Définir une plage de dates à verrouiller</p>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger rounded-3 border-0 shadow-sm mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Erreurs de validation :</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('financial-periods.store') }}">
        @csrf
        <div class="row g-4">

            {{-- Informations principales --}}
            <div class="col-lg-8">
                <div class="card form-card mb-4">
                    <div class="card-body p-4">
                        <div class="section-title">Informations générales</div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Nom de la période <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control rounded-3 @error('name') is-invalid @enderror"
                                       value="{{ old('name') }}" placeholder="Ex: Clôture trimestre 1 - 2025/2026" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date de début <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control rounded-3 @error('start_date') is-invalid @enderror"
                                       value="{{ old('start_date') }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Date de fin <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" class="form-control rounded-3 @error('end_date') is-invalid @enderror"
                                       value="{{ old('end_date') }}" required>
                                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Statut initial</label>
                                <select name="status" class="form-select rounded-3">
                                    <option value="open"   @selected(old('status','open') === 'open')>Ouverte</option>
                                    <option value="closed" @selected(old('status') === 'closed')>Clôturée directement</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Année scolaire</label>
                                <select name="school_year_id" class="form-select rounded-3">
                                    <option value="">— Aucune —</option>
                                    @foreach($schoolYears as $y)
                                    <option value="{{ $y->id }}" @selected(old('school_year_id') == $y->id)>{{ $y->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Notes</label>
                                <textarea name="notes" class="form-control rounded-3" rows="2"
                                          placeholder="Observations sur cette période...">{{ old('notes') }}</textarea>
                            </div>
                            <div id="closure-reason-field" style="display:none" class="col-12">
                                <label class="form-label fw-semibold">Raison de clôture <span class="text-danger">*</span></label>
                                <textarea name="closure_reason" class="form-control rounded-3" rows="2"
                                          placeholder="Pourquoi cette période est clôturée immédiatement...">{{ old('closure_reason') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Portée --}}
                <div class="card form-card">
                    <div class="card-body p-4">
                        <div class="section-title">Portée du verrouillage</div>
                        <p class="text-muted small mb-3">Choisissez quels types d'écritures seront bloqués dans cette plage de dates.</p>
                        <div class="row g-3">
                            @php
                                $scopeOptions = [
                                    'all'      => ['label'=>'Toutes les écritures','desc'=>'Bloque paiements, dépenses ET paie','icon'=>'bi-asterisk','color'=>'rgba(111,66,193,.12)','textColor'=>'#6f42c1'],
                                    'payments' => ['label'=>'Paiements seulement','desc'=>'Bloque uniquement les paiements de factures','icon'=>'bi-cash-coin','color'=>'rgba(13,110,253,.12)','textColor'=>'#0d6efd'],
                                    'expenses' => ['label'=>'Dépenses seulement','desc'=>'Bloque uniquement les dépenses/charges','icon'=>'bi-receipt-cutoff','color'=>'rgba(220,53,69,.12)','textColor'=>'#dc3545'],
                                    'payroll'  => ['label'=>'Paie seulement','desc'=>'Bloque bulletins, avances et paiements de salaires','icon'=>'bi-person-badge','color'=>'rgba(253,126,20,.12)','textColor'=>'#fd7e14'],
                                ];
                            @endphp
                            @foreach($scopeOptions as $value => $opt)
                            <div class="col-md-6">
                                <label class="d-block w-100">
                                    <input type="radio" name="scope" value="{{ $value }}" class="d-none"
                                           @checked(old('scope', 'all') === $value)>
                                    <div class="scope-option {{ old('scope','all') === $value ? 'border-purple' : '' }}">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="scope-icon" style="background:{{ $opt['color'] }};color:{{ $opt['textColor'] }};">
                                                <i class="bi {{ $opt['icon'] }}"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold small">{{ $opt['label'] }}</div>
                                                <div class="text-muted" style="font-size:.75rem;">{{ $opt['desc'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            @endforeach
                        </div>
                        @error('scope')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- Sidebar options --}}
            <div class="col-lg-4">
                <div class="card form-card mb-4">
                    <div class="card-body p-4">
                        <div class="section-title">Options de sécurité</div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="allow_admin_override" value="1"
                                   id="allowOverride" @checked(old('allow_admin_override', true))>
                            <label class="form-check-label fw-semibold" for="allowOverride">
                                Autoriser l'override admin
                            </label>
                            <div class="text-muted small mt-1">
                                Si activé, un administrateur peut écrire dans cette période clôturée avec justification. L'action est auditée.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card form-card" style="background:rgba(255,193,7,.05);border:1px solid rgba(255,193,7,.3)!important;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-info-circle-fill text-warning fs-5 flex-shrink-0"></i>
                            <div>
                                <div class="fw-semibold small mb-1">Comment ça fonctionne ?</div>
                                <ul class="text-muted small ps-3 mb-0">
                                    <li>Une période <strong>Ouverte</strong> n'a aucun effet bloquant.</li>
                                    <li>Une période <strong>Clôturée</strong> empêche toute nouvelle écriture dans sa plage de dates et sa portée.</li>
                                    <li>Si "override admin" est activé, un admin peut forcer avec une raison (tracé dans l'audit).</li>
                                    <li>Vous pouvez rouvrir une période à tout moment.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-lg rounded-3">
                        <i class="bi bi-plus-circle-fill me-2"></i>Créer la période
                    </button>
                    <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-secondary rounded-3">
                        Annuler
                    </a>
                </div>
            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
// Afficher champ raison de clôture si statut = closed
const statusSelect = document.querySelector('select[name="status"]');
const closureField = document.getElementById('closure-reason-field');
function toggleClosureReason() {
    const show = statusSelect.value === 'closed';
    closureField.style.display = show ? 'block' : 'none';
    closureField.querySelector('textarea').required = show;
}
statusSelect.addEventListener('change', toggleClosureReason);
toggleClosureReason();

// Highlight scope radio on click
document.querySelectorAll('input[name="scope"]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.scope-option').forEach(o => o.style.borderColor = '');
        if (radio.checked) radio.closest('label').querySelector('.scope-option').style.borderColor = '#6f42c1';
    });
});
// Init highlight
document.querySelectorAll('input[name="scope"]:checked').forEach(radio => {
    radio.closest('label').querySelector('.scope-option').style.borderColor = '#6f42c1';
});
</script>
@endpush
