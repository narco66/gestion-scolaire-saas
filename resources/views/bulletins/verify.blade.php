<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de bulletin — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --radius: 16px; --shadow: 0 8px 40px rgba(35,46,71,.12); }
        body { background: #f0f4fa; min-height: 100vh; display: flex; align-items: center; }
        .verify-card { border: none; border-radius: var(--radius); box-shadow: var(--shadow); max-width: 600px; width: 100%; }
        .icon-shield { font-size: 4rem; }
        .field-row { display: flex; gap: .5rem; margin-bottom: .5rem; font-size: .85rem; }
        .field-lbl { font-weight: 600; color: #6c757d; min-width: 170px; }
        .uid-mono  { font-family: monospace; font-size: .78rem; word-break: break-all; color: #495057; }
    </style>
</head>
<body>
<div class="container py-5 d-flex justify-content-center">
    <div class="card verify-card p-4 p-md-5">

        {{-- Header --}}
        <div class="text-center mb-4">
            <div class="fw-bold fs-5 text-secondary mb-1">{{ config('app.name') }}</div>
            <h5 class="fw-bold mb-0">Vérification d'authenticité</h5>
            <p class="text-muted small mt-1">Bulletin scolaire officiel</p>
        </div>

        @if(! $found)
        {{-- UID introuvable --}}
        <div class="text-center">
            <div class="icon-shield text-danger mb-3">
                <i class="bi bi-shield-x-fill"></i>
            </div>
            <h5 class="fw-bold text-danger mb-2">Bulletin introuvable</h5>
            <p class="text-muted">
                Aucun bulletin ne correspond à l'identifiant :<br>
                <code class="uid-mono d-block mt-2 p-2 bg-light rounded">{{ $uid }}</code>
            </p>
            <p class="text-muted small mt-3">
                Ce bulletin n'existe pas dans notre système. Il peut s'agir d'un document falsifié ou d'une erreur de saisie.
            </p>
        </div>

        @elseif(! $valid)
        {{-- Trouvé mais signature invalide --}}
        <div class="text-center">
            <div class="icon-shield text-warning mb-3">
                <i class="bi bi-shield-exclamation-fill"></i>
            </div>
            <h5 class="fw-bold text-warning mb-2">Signature invalide</h5>
            <p class="text-muted">
                Un bulletin avec cet identifiant existe, mais sa <strong>signature cryptographique ne correspond pas</strong>.
                Le document a peut-être été modifié.
            </p>
            <div class="alert alert-warning rounded-3 text-start small mt-3">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Ce bulletin ne peut pas être considéré comme authentique. Contactez l'établissement.
            </div>
        </div>

        @else
        {{-- Valide --}}
        <div class="text-center mb-4">
            <div class="icon-shield text-success mb-3">
                <i class="bi bi-shield-fill-check"></i>
            </div>
            <h5 class="fw-bold text-success mb-1">Document authentifié</h5>
            <p class="text-muted small">La signature cryptographique est valide. Ce bulletin est authentique.</p>
        </div>

        <div class="card border-0 rounded-3 mb-3" style="background:#f7f9fc;">
            <div class="card-body p-3">
                <div class="fw-bold text-uppercase small text-secondary mb-2" style="letter-spacing:.05em;">
                    Informations du bulletin
                </div>

                <div class="field-row">
                    <span class="field-lbl">Élève :</span>
                    <span><strong>{{ strtoupper($bulletin->eleve?->nom ?? '—') }} {{ $bulletin->eleve?->prenom ?? '' }}</strong></span>
                </div>
                <div class="field-row">
                    <span class="field-lbl">Matricule :</span>
                    <span>{{ $bulletin->eleve?->matricule ?? '—' }}</span>
                </div>
                <div class="field-row">
                    <span class="field-lbl">Classe :</span>
                    <span>{{ $bulletin->eleve?->classe?->nom ?? '—' }}</span>
                </div>
                <div class="field-row">
                    <span class="field-lbl">Période :</span>
                    <span>{{ $bulletin->period?->name ?? $bulletin->periode }}</span>
                </div>
                <div class="field-row">
                    <span class="field-lbl">Moyenne générale :</span>
                    <span class="fw-bold">{{ $bulletin->moyenne !== null ? number_format((float) $bulletin->moyenne, 2) . ' / 20' : '—' }}</span>
                </div>
                @if($bulletin->decision)
                <div class="field-row">
                    <span class="field-lbl">Décision :</span>
                    <span>
                        @php
                            $decisionClass = match($bulletin->decision) {
                                'admis'      => 'success',
                                'ajourné'    => 'warning',
                                'redoublant' => 'danger',
                                default      => 'secondary',
                            };
                        @endphp
                        <span class="badge bg-{{ $decisionClass }}">{{ strtoupper($bulletin->decision) }}</span>
                    </span>
                </div>
                @endif
                <div class="field-row mt-2">
                    <span class="field-lbl">Généré le :</span>
                    <span>{{ $bulletin->generated_at?->format('d/m/Y à H:i') ?? '—' }}</span>
                </div>
                @if($bulletin->generatedBy)
                <div class="field-row">
                    <span class="field-lbl">Par :</span>
                    <span>{{ $bulletin->generatedBy->name }}</span>
                </div>
                @endif

                <hr class="my-2">
                <div class="field-row">
                    <span class="field-lbl">Identifiant UID :</span>
                    <span class="uid-mono">{{ $bulletin->bulletin_uid }}</span>
                </div>
                <div class="field-row">
                    <span class="field-lbl">Signature HMAC :</span>
                    <span class="uid-mono" style="font-size:.7rem;">{{ substr($bulletin->hmac_signature, 0, 32) }}…</span>
                </div>
            </div>
        </div>

        <div class="alert alert-success border-0 rounded-3 small">
            <i class="bi bi-check-circle-fill me-2"></i>
            Ce document est <strong>authentique et non altéré</strong>. Émis par
            <strong>{{ $bulletin->eleve?->tenant?->nom ?? config('app.name') }}</strong>.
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
