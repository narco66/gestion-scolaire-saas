@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-4">Envoyer une notification par e-mail</h2>

    @if(session('success'))
        <div class="alert alert-success shadow-sm">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger shadow-sm">
            <i class="bi bi-x-circle"></i> {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.email.send') }}" class="card border-0 shadow-sm p-4">
        @csrf
        <div class="row g-3">
            <!-- Choix du mode d'envoi -->
            <div class="col-md-6">
                <label class="form-label fw-semibold">Envoyer à <span class="text-danger">*</span></label>
                <select id="destType" class="form-select" onchange="toggleDestinataires(this.value)">
                    <option value="utilisateurs">Utilisateurs</option>
                    <option value="role">Rôle / Groupe</option>
                    <option value="tous">Tous les utilisateurs</option>
                </select>
            </div>
        </div>

        <div id="zone-utilisateurs" class="row g-3 mt-3">
            <div class="col-12">
                <label class="form-label">Destinataire(s) (maintenez Ctrl pour sélection multiple)</label>
                <select name="recipients[]" class="form-select" multiple size="6" required>
                    @foreach($utilisateurs as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} &lt;{{ $user->email }}&gt;</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div id="zone-role" class="row g-3 mt-3" style="display:none;">
            <div class="col-12">
                <label class="form-label">Sélectionnez un rôle</label>
                <select name="role" class="form-select">
                    <option value="">-- Choisir un rôle --</option>
                    @foreach(\Spatie\Permission\Models\Role::orderBy('name')->get() as $role)
                        <option value="{{ $role->id }}">{{ ucfirst($role->name) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row g-3 mt-2">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Sujet <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" required>
                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-12">
                <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                <textarea name="body" rows="6" class="form-control @error('body') is-invalid @enderror" required>{{ old('body') }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mt-4 d-flex justify-content-end gap-2">
            <button type="reset" class="btn btn-outline-secondary">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-envelope-fill"></i> Envoyer</button>
        </div>
    </form>
</div>

<script>
function toggleDestinataires(val) {
    document.getElementById('zone-utilisateurs').style.display = (val === 'utilisateurs') ? '' : 'none';
    document.getElementById('zone-role').style.display = (val === 'role') ? '' : 'none';
}
</script>
@endsection
