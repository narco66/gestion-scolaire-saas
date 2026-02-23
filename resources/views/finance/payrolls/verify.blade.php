<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verification bulletin de paie - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --radius: 16px; --shadow: 0 8px 40px rgba(35,46,71,.12); }
        body { background: #f4f7fb; min-height: 100vh; display: flex; align-items: center; }
        .verify-card { border: none; border-radius: var(--radius); box-shadow: var(--shadow); max-width: 720px; width: 100%; }
        .icon-shield { font-size: 3.6rem; }
        .field-row { display: flex; gap: .5rem; margin-bottom: .5rem; font-size: .9rem; }
        .field-lbl { font-weight: 600; color: #6c757d; min-width: 180px; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; word-break: break-all; }
    </style>
</head>
<body>
<div class="container py-5 d-flex justify-content-center">
    <div class="card verify-card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="fw-bold fs-5 text-secondary mb-1">{{ config('app.name') }}</div>
            <h5 class="fw-bold mb-0">Verification d'authenticite</h5>
            <p class="text-muted small mt-1">Bulletin de paie</p>
        </div>

        @if(! $found)
            <div class="text-center">
                <div class="icon-shield text-danger mb-3"><i class="bi bi-shield-x-fill"></i></div>
                <h5 class="fw-bold text-danger mb-2">Bulletin introuvable</h5>
                <p class="text-muted mb-1">Aucun bulletin de paie ne correspond au code bulletin:</p>
                <div class="mono small bg-light rounded p-2 d-inline-block">{{ $number }}</div>
            </div>
        @elseif(! $valid)
            <div class="text-center">
                <div class="icon-shield text-warning mb-3"><i class="bi bi-shield-exclamation-fill"></i></div>
                <h5 class="fw-bold text-warning mb-2">Code de verification invalide</h5>
                <p class="text-muted">Le bulletin existe, mais le code de verification fourni ne correspond pas.</p>
            </div>
            <div class="alert alert-warning mt-3 small">
                <div><strong>Bulletin:</strong> <span class="mono">{{ $number }}</span></div>
                <div><strong>Code fourni:</strong> <span class="mono">{{ $code }}</span></div>
            </div>
        @else
            @php
                $teacherName = trim((string) (($payroll->enseignant->nom ?? '').' '.($payroll->enseignant->prenom ?? '')));
            @endphp
            <div class="text-center mb-4">
                <div class="icon-shield text-success mb-3"><i class="bi bi-shield-fill-check"></i></div>
                <h5 class="fw-bold text-success mb-1">Bulletin de paie authentifie</h5>
                <p class="text-muted small">Le code de verification correspond aux donnees serveur du bulletin de paie.</p>
            </div>

            <div class="card border-0 rounded-3 mb-3" style="background:#f7f9fc;">
                <div class="card-body p-3">
                    <div class="fw-bold text-uppercase small text-secondary mb-3" style="letter-spacing:.05em;">Informations du bulletin</div>

                    <div class="field-row"><span class="field-lbl">Code bulletin :</span><span class="mono">{{ $payroll->number }}</span></div>
                    <div class="field-row"><span class="field-lbl">Enseignant :</span><span><strong>{{ $teacherName ?: '-' }}</strong></span></div>
                    <div class="field-row"><span class="field-lbl">Periode :</span><span>{{ $verification['period_title'] ?? sprintf('%02d/%d', $payroll->period_month, $payroll->period_year) }}</span></div>
                    <div class="field-row"><span class="field-lbl">Statut :</span><span><span class="badge bg-secondary">{{ strtoupper((string) $payroll->status) }}</span></span></div>
                    <div class="field-row"><span class="field-lbl">Brut :</span><span>{{ number_format((float) ($verification['totals']['gross'] ?? 0), 0, ',', ' ') }} CFA</span></div>
                    <div class="field-row"><span class="field-lbl">Retenues :</span><span>{{ number_format((float) ($verification['totals']['deductions'] ?? 0), 0, ',', ' ') }} CFA</span></div>
                    <div class="field-row"><span class="field-lbl">Net a payer :</span><span class="fw-bold">{{ number_format((float) ($verification['totals']['net'] ?? 0), 0, ',', ' ') }} CFA</span></div>

                    <hr class="my-2">
                    <div class="field-row"><span class="field-lbl">Code verification :</span><span class="mono">{{ $verification['code'] ?? $code }}</span></div>
                    <div class="field-row"><span class="field-lbl">Hash :</span><span class="mono small">{{ $verification['hash'] ?? '-' }}</span></div>
                </div>
            </div>

            <div class="alert alert-success border-0 rounded-3 small">
                <i class="bi bi-check-circle-fill me-2"></i>
                Document interne valide selon les donnees du systeme.
            </div>
        @endif

        <div class="text-center mt-3">
            <a href="{{ url('/') }}" class="btn btn-outline-secondary btn-sm rounded-3">
                <i class="bi bi-house me-1"></i>Accueil
            </a>
        </div>
    </div>
</div>
</body>
</html>

