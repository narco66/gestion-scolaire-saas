<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bulletin de paie {{ $payslipCode }}</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 12mm 16mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { width: 100%; margin-bottom: 10px; }
        .header table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: top; }
        .logo-box { width: 78px; height: 78px; border: 1px solid #d1d5db; border-radius: 6px; text-align: center; vertical-align: middle; color: #6b7280; font-size: 10px; }
        .org-name { font-size: 16px; font-weight: 700; color: #111827; }
        .org-meta { font-size: 10px; color: #4b5563; line-height: 1.45; }
        .title-wrap { text-align: right; }
        .doc-title { font-size: 17px; font-weight: 800; letter-spacing: .3px; }
        .doc-subtitle { font-size: 11px; color: #4b5563; margin-top: 3px; }
        .doc-code { margin-top: 8px; display: inline-block; border: 1px solid #cbd5e1; padding: 4px 8px; border-radius: 999px; font-size: 10px; }

        .section { margin-top: 10px; }
        .section-title { font-size: 11px; font-weight: 700; color: #111827; margin: 0 0 5px; text-transform: uppercase; letter-spacing: .3px; }
        .card { border: 1px solid #dbe3ee; border-radius: 8px; padding: 8px; }
        .grid-2 { width: 100%; border-collapse: collapse; }
        .grid-2 td { width: 50%; padding: 4px 6px; vertical-align: top; }
        .label { color: #6b7280; font-size: 9px; text-transform: uppercase; letter-spacing: .25px; }
        .value { font-weight: 600; margin-top: 2px; }

        table.lines { width: 100%; border-collapse: collapse; margin-top: 5px; }
        table.lines th, table.lines td { border: 1px solid #dbe3ee; padding: 6px 7px; vertical-align: top; }
        table.lines th { background: #f8fafc; color: #334155; font-weight: 700; font-size: 10px; }
        table.lines td { font-size: 10px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .muted { color: #6b7280; }
        .nowrap { white-space: nowrap; }
        .subject-accent { border-left-width: 4px !important; }

        .totals-grid { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin-top: 6px; }
        .totals-grid td { vertical-align: top; }
        .summary-card { border: 1px solid #dbe3ee; border-radius: 8px; padding: 8px; }
        .summary-row { display: table; width: 100%; margin: 2px 0; }
        .summary-row .k, .summary-row .v { display: table-cell; }
        .summary-row .k { color: #6b7280; }
        .summary-row .v { text-align: right; font-weight: 700; }
        .net-highlight { border: 2px solid #0f766e; background: #ecfdf5; border-radius: 10px; padding: 10px; }
        .net-label { font-size: 10px; text-transform: uppercase; color: #0f766e; font-weight: 700; }
        .net-value { font-size: 18px; font-weight: 800; color: #064e3b; margin-top: 3px; }
        .net-words { margin-top: 4px; color: #065f46; font-size: 10px; }

        .signatures { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin-top: 12px; }
        .signature-box { border: 1px solid #dbe3ee; border-radius: 8px; padding: 8px; height: 84px; }
        .signature-title { font-weight: 700; font-size: 10px; margin-bottom: 8px; }
        .signature-line { margin-top: 42px; border-top: 1px solid #cbd5e1; padding-top: 3px; font-size: 9px; color: #6b7280; text-align: center; }

        .footer { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 9px; color: #6b7280; }
        .footer table { width: 100%; border-collapse: collapse; }
        .footer td { padding-top: 3px; border-top: 1px solid #e5e7eb; vertical-align: top; }
        .small { font-size: 9px; }
        .pill { display: inline-block; border: 1px solid #cbd5e1; border-radius: 999px; padding: 2px 6px; font-size: 9px; margin-right: 4px; }
    </style>
</head>
<body>
@php
    $teacherName = trim((string) (($teacher->nom ?? '').' '.($teacher->prenom ?? '')));
    $teacherFunction = $teacher->specialisation ?? $teacher->qualification ?? ($teacher->matiere ?? 'Enseignant');
    $tenantName = $tenant->nom ?? config('app.name', 'Etablissement scolaire');
    $tenantAddress = $tenant->adresse ?? '';
    $tenantPhone = $tenant->telephone ?? '';
    $tenantEmail = $tenant->email ?? '';
    $tenantNif = $tenant->nif ?? null;
    $tenantRccm = $tenant->rccm ?? null;

    $subjectPalette = ['#0ea5e9', '#22c55e', '#f97316', '#e11d48', '#8b5cf6', '#14b8a6', '#eab308', '#ef4444', '#3b82f6', '#10b981', '#a855f7', '#f59e0b'];
    $lineColor = function (string $label) use ($subjectPalette) {
        $hash = 0;
        for ($i = 0; $i < strlen($label); $i++) {
            $hash = (($hash << 5) - $hash) + ord($label[$i]);
            $hash &= 0x7fffffff;
        }
        return $subjectPalette[$hash % count($subjectPalette)];
    };
@endphp

<div class="header">
    <table>
        <tr>
            <td style="width: 58%;">
                <table>
                    <tr>
                        <td style="width: 86px;">
                            <div class="logo-box">LOGO</div>
                        </td>
                        <td>
                            <div class="org-name">{{ $tenantName }}</div>
                            <div class="org-meta">
                                @if($tenantAddress !== ''){{ $tenantAddress }}<br>@endif
                                @if($tenantPhone !== '')Tel: {{ $tenantPhone }} @endif
                                @if($tenantEmail !== '') | Email: {{ $tenantEmail }}@endif
                                @if($tenantNif || $tenantRccm)<br>@endif
                                @if($tenantNif)<span>NIF: {{ $tenantNif }}</span>@endif
                                @if($tenantRccm)<span> | RCCM: {{ $tenantRccm }}</span>@endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="title-wrap">
                <div class="doc-title">BULLETIN DE PAIE</div>
                <div class="doc-subtitle">{{ $periodTitle }}</div>
                <div class="doc-code">Code bulletin: {{ $payslipCode }}</div>
            </td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Identite employe</div>
    <div class="card">
        <table class="grid-2">
            <tr>
                <td>
                    <div class="label">Nom et prenom</div>
                    <div class="value">{{ $teacherName ?: '-' }}</div>
                </td>
                <td>
                    <div class="label">Matricule / Code</div>
                    <div class="value">{{ $teacher->id ? 'ENS-'.str_pad((string) $teacher->id, 5, '0', STR_PAD_LEFT) : '-' }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Fonction / Grade</div>
                    <div class="value">{{ $teacherFunction ?: 'Enseignant' }}</div>
                </td>
                <td>
                    <div class="label">Type de contrat / Statut</div>
                    <div class="value">{{ $teacher->statut ?: 'Non renseigne' }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Periode de paie</div>
                    <div class="value">{{ $periodTitle }}</div>
                </td>
                <td>
                    <div class="label">Mode de paiement</div>
                    <div class="value">{{ $paymentContext['mode'] ?? 'Non precise' }} @if(!empty($paymentContext['support'])) | {{ $paymentContext['support'] }} @endif</div>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="section">
    <div class="section-title">Remunerations</div>
    <table class="lines">
        <thead>
            <tr>
                <th style="width: 46%;">Libelle</th>
                <th style="width: 18%;" class="right">Base</th>
                <th style="width: 14%;" class="right">Taux</th>
                <th style="width: 22%;" class="right">Montant</th>
            </tr>
        </thead>
        <tbody>
            @forelse(($lines['earnings'] ?? []) as $line)
                @php $accent = $lineColor((string) ($line['label'] ?? 'Gain')); @endphp
                <tr>
                    <td class="subject-accent" style="border-left-color: {{ $accent }};">{{ $line['label'] ?? '-' }}</td>
                    <td class="right">{{ isset($line['base']) && $line['base'] !== null ? number_format((float) $line['base'], 2, ',', ' ') : '-' }}</td>
                    <td class="right">{{ isset($line['taux']) && $line['taux'] !== null ? number_format((float) $line['taux'], 2, ',', ' ') : '-' }}</td>
                    <td class="right nowrap">{{ number_format((float) ($line['montant'] ?? 0), 0, ',', ' ') }} CFA</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center muted">Aucune ligne de remuneration</td></tr>
            @endforelse
            <tr>
                <td colspan="3" class="right"><strong>TOTAL BRUT</strong></td>
                <td class="right nowrap"><strong>{{ number_format((float) $totals['gross'], 0, ',', ' ') }} CFA</strong></td>
            </tr>
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Retenues</div>
    <table class="lines">
        <thead>
            <tr>
                <th style="width: 46%;">Libelle</th>
                <th style="width: 18%;" class="right">Base</th>
                <th style="width: 14%;" class="right">Taux</th>
                <th style="width: 22%;" class="right">Montant</th>
            </tr>
        </thead>
        <tbody>
            @forelse(($lines['deductions'] ?? []) as $line)
                @php $accent = $lineColor((string) ($line['label'] ?? 'Retenue')); @endphp
                <tr>
                    <td class="subject-accent" style="border-left-color: {{ $accent }};">{{ $line['label'] ?? '-' }}</td>
                    <td class="right">{{ isset($line['base']) && $line['base'] !== null ? number_format((float) $line['base'], 2, ',', ' ') : '-' }}</td>
                    <td class="right">{{ isset($line['taux']) && $line['taux'] !== null ? number_format((float) $line['taux'], 2, ',', ' ') : '-' }}</td>
                    <td class="right nowrap">{{ number_format((float) ($line['montant'] ?? 0), 0, ',', ' ') }} CFA</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center muted">Aucune retenue</td></tr>
            @endforelse
            <tr>
                <td colspan="3" class="right"><strong>TOTAL RETENUES</strong></td>
                <td class="right nowrap"><strong>{{ number_format((float) $totals['deductions'], 0, ',', ' ') }} CFA</strong></td>
            </tr>
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Recapitulatif</div>
    <table class="totals-grid">
        <tr>
            <td style="width: 58%;">
                <div class="summary-card">
                    <div class="summary-row"><div class="k">Total brut</div><div class="v">{{ number_format((float) $totals['gross'], 0, ',', ' ') }} CFA</div></div>
                    <div class="summary-row"><div class="k">Total retenues</div><div class="v">{{ number_format((float) $totals['deductions'], 0, ',', ' ') }} CFA</div></div>
                    <div class="summary-row"><div class="k">Montant deja paye</div><div class="v">{{ number_format((float) $totals['paid'], 0, ',', ' ') }} CFA</div></div>
                    <div class="summary-row"><div class="k">Reste a payer</div><div class="v">{{ number_format((float) $totals['remaining'], 0, ',', ' ') }} CFA</div></div>
                    @if(!empty($paymentContext['reference']))
                        <div class="summary-row"><div class="k">Reference paiement</div><div class="v">{{ $paymentContext['reference'] }}</div></div>
                    @endif
                </div>
            </td>
            <td>
                <div class="net-highlight">
                    <div class="net-label">Net a payer</div>
                    <div class="net-value">{{ number_format((float) $totals['net'], 0, ',', ' ') }} CFA</div>
                    @if(!empty($netInWords))
                        <div class="net-words">{{ $netInWords }}</div>
                    @endif
                </div>
                <div style="margin-top:8px;">
                    <span class="pill">Statut: {{ strtoupper((string) $payroll->status) }}</span>
                    @if($paymentContext['payment_date'])
                        <span class="pill">Reglement: {{ optional($paymentContext['payment_date'])->format('d/m/Y') }}</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Signatures</div>
    <table class="signatures">
        <tr>
            <td>
                <div class="signature-box">
                    <div class="signature-title">Employeur / Direction</div>
                    <div class="signature-line">Nom, signature et cachet</div>
                </div>
            </td>
            <td>
                <div class="signature-box">
                    <div class="signature-title">Responsable RH / Paie</div>
                    <div class="small muted">Edite le {{ $generatedAt->format('d/m/Y H:i') }} @if($payroll->validator) par {{ $payroll->validator->name }} @endif</div>
                    <div class="signature-line">Nom et signature</div>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="footer">
    <table>
        <tr>
            <td style="width: 60%;">
                {{ $legalNotice }}
            </td>
            <td style="text-align: right;">
                Verification: {{ $verificationCode }}<br>
                Hash: {{ substr($verificationHash, 0, 24) }}...<br>
                <span style="font-size:8px;">URL: {{ $verificationUrl ?? '-' }}</span>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
