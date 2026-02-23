<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin Officiel — {{ $bulletin->eleve?->nom }} {{ $bulletin->eleve?->prenom }}</title>
    <style>
        /* ── @page A4 — marges DomPDF ── */
        @page {
            size: A4 portrait;
            margin: 12mm 14mm 10mm 14mm;
        }

        /* ── Reset & base ── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9pt;
            color: #111;
            background: #fff;
            width: 100%;
        }

        /* ── Wrapper sans padding — géré par @page ── */
        .page { width: 100%; }

        /* ─────────────────────────────────────────────────
           EN-TÊTE INSTITUTIONNEL
        ───────────────────────────────────────────────── */
        .header-wrap {
            border: 2px solid #1a2a4a;
            margin-bottom: 7px;
            padding: 5px 8px;
        }
        .header-top {
            width: 100%;
            border-collapse: collapse;
        }
        /* DomPDF : table-cell pour les colonnes d'en-tête */
        .hd-logo   { width: 68px; vertical-align: middle; }
        .hd-center { vertical-align: middle; text-align: center; }
        .hd-right  { width: 90px; vertical-align: middle; text-align: right; font-size: 7.5pt; color: #555; }

        .hd-logo-box {
            width: 58px; height: 58px;
            border: 1px solid #ccc;
            text-align: center;
            line-height: 58px;
            font-size: 6pt;
            color: #aaa;
        }
        .republic-name { font-size: 8pt; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
        .ministry-name { font-size: 7.5pt; color: #444; margin-top: 1px; }
        .school-name   { font-size: 13pt; font-weight: 700; color: #1a2a4a; text-transform: uppercase; margin-top: 3px; }
        .school-info   { font-size: 7pt; color: #666; margin-top: 2px; }

        .doc-title {
            text-align: center;
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            color: #1a2a4a;
            border-top: 1.5px solid #1a2a4a;
            border-bottom: 1.5px solid #1a2a4a;
            padding: 3px 0;
            margin-top: 5px;
        }

        /* ─────────────────────────────────────────────────
           TITRES DE SECTION
        ───────────────────────────────────────────────── */
        .section-title {
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #fff;
            background: #1a2a4a;
            padding: 3px 7px;
        }

        /* ─────────────────────────────────────────────────
           TABLEAU IDENTITÉ
        ───────────────────────────────────────────────── */
        .identity-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .identity-table td {
            border: 1px solid #ccc;
            padding: 3px 6px;
            font-size: 8.5pt;
            vertical-align: middle;
        }
        .identity-table .lbl {
            background: #f0f4fa;
            font-weight: 700;
            width: 32%;
            color: #1a2a4a;
        }

        /* ─────────────────────────────────────────────────
           TABLEAU NOTES
        ───────────────────────────────────────────────── */
        .notes-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 8pt;
            table-layout: fixed;
        }
        .notes-table th {
            background: #1a2a4a;
            color: #fff;
            padding: 4px 3px;
            text-align: center;
            border: 1px solid #0d1f40;
            font-size: 7.5pt;
            font-weight: 700;
            overflow: hidden;
        }
        .notes-table th.th-left { text-align: left; }
        .notes-table td {
            border: 1px solid #ccc;
            padding: 3px 4px;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }
        .notes-table td.td-left { text-align: left; }
        .notes-table tr.even-row td { background: #f7f9fc; }
        .notes-table tr.total-row td {
            background: #e8edf5;
            font-weight: 700;
            border-top: 2px solid #1a2a4a;
        }
        .note-low  { color: #c0392b; font-weight: 700; }
        .note-mid  { color: #e67e22; }
        .note-high { color: #27ae60; font-weight: 700; }

        /* ─────────────────────────────────────────────────
           BILAN GÉNÉRAL (layout table DomPDF-safe)
        ───────────────────────────────────────────────── */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            border: 1px solid #1a2a4a;
        }
        .sum-left  {
            width: 62%;
            vertical-align: top;
            padding: 6px 8px;
            border-right: 1px solid #1a2a4a;
        }
        .sum-right {
            width: 38%;
            vertical-align: top;
            padding: 6px 8px;
            background: #f7f9fc;
        }

        .kpi-table { width: 100%; border-collapse: collapse; }
        .kpi-lbl   { font-weight: 700; color: #1a2a4a; font-size: 8pt; padding: 2px 4px 2px 0; white-space: nowrap; width: 52%; vertical-align: top; }
        .kpi-val   { font-size: 8.5pt; padding: 2px 0; vertical-align: top; }

        .mention-badge {
            display: inline-block;
            padding: 2px 8px;
            font-weight: 700;
            font-size: 8pt;
            background: #e8f5e9;
            color: #1b5e20;
            border: 1px solid #81c784;
        }
        .mention-badge.low { background: #fdecea; color: #b71c1c; border-color: #ef9a9a; }
        .mention-badge.mid { background: #fff8e1; color: #7b5800; border-color: #ffd54f; }

        .decision-box {
            margin-top: 6px;
            padding: 5px 8px;
            font-weight: 700;
            font-size: 9pt;
            text-align: center;
        }
        .d-admis      { background: #e8f5e9; color: #1b5e20; border: 1.5px solid #43a047; }
        .d-ajourne    { background: #fff8e1; color: #7b5800; border: 1.5px solid #ffb300; }
        .d-redoublant { background: #fdecea; color: #b71c1c; border: 1.5px solid #e53935; }
        .d-pending    { background: #f0f4fa; color: #666; border: 1px dashed #bbb; font-style: italic; font-weight: normal; font-size: 7.5pt; }

        /* ─────────────────────────────────────────────────
           VIE SCOLAIRE
        ───────────────────────────────────────────────── */
        .school-life-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 8.5pt;
            table-layout: fixed;
        }
        .school-life-table th {
            background: #1a2a4a;
            color: #fff;
            padding: 3px 6px;
            text-align: center;
            border: 1px solid #0d1f40;
            font-size: 8pt;
        }
        .school-life-table td { border: 1px solid #ccc; padding: 3px 6px; text-align: center; }
        .school-life-table td.td-left { text-align: left; font-style: italic; font-size: 7.5pt; color: #666; }

        /* ─────────────────────────────────────────────────
           SIGNATURES (table DomPDF-safe)
        ───────────────────────────────────────────────── */
        .signature-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 4px 0;
            margin-top: 8px;
        }
        .sig-cell {
            width: 33%;
            text-align: center;
            border: 1px solid #ccc;
            padding: 5px 4px;
            vertical-align: top;
        }
        .sig-title { font-size: 7.5pt; font-weight: 700; color: #1a2a4a; padding-bottom: 22px; display: block; }
        .sig-line  { border-top: 1px solid #aaa; margin: 0 10px; }
        .sig-name  { font-size: 7pt; color: #666; margin-top: 2px; display: block; }

        /* ─────────────────────────────────────────────────
           PIED ANTI-FALSIFICATION (table DomPDF-safe)
        ───────────────────────────────────────────────── */
        .security-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            border-top: 1.5px solid #1a2a4a;
            padding-top: 0;
        }
        .sec-left  { vertical-align: top; padding-top: 5px; padding-right: 8px; }
        .sec-right { width: 90px; text-align: center; vertical-align: top; padding-top: 5px; }

        .uid-label  { font-size: 7pt; font-weight: 700; color: #1a2a4a; }
        .uid-value  { font-size: 6.5pt; font-family: monospace; color: #333; word-break: break-all; }
        .hmac-label { font-size: 6pt; color: #999; margin-top: 2px; }
        .hmac-value { font-size: 5.5pt; font-family: monospace; color: #bbb; word-break: break-all; }
        .verify-url { font-size: 6.5pt; color: #1a2a4a; margin-top: 3px; }
        .gen-info   { font-size: 6pt; color: #888; margin-top: 2px; }

        .qr-img     { width: 80px; height: 80px; }
        .qr-scan    { font-size: 6pt; color: #888; margin-top: 2px; }
    </style>
</head>
<body>
<div class="page">

    {{-- ══════════════════════════════════════════
         EN-TÊTE INSTITUTIONNEL
    ══════════════════════════════════════════ --}}
    <div class="header-wrap">
        <table class="header-top">
            <tr>
                <td class="hd-logo">
                    <div class="hd-logo-box">LOGO<br>ÉTABL.</div>
                </td>
                <td class="hd-center">
                    @php
                        $tenant = $bulletin->eleve?->tenant ?? \App\Models\Tenant::find($bulletin->tenant_id);
                    @endphp
                    <div class="republic-name">République</div>
                    <div class="ministry-name">Ministère de l'Éducation Nationale</div>
                    <div class="school-name">{{ $tenant?->nom ?? 'Établissement Scolaire' }}</div>
                    <div class="school-info">{{ $tenant?->domaine ?? '' }}</div>
                </td>
                <td class="hd-right">
                    Année scolaire<br>
                    <strong>{{ $bulletin->period?->schoolYear?->name ?? ($bulletin->period?->name ?? $bulletin->periode) }}</strong>
                </td>
            </tr>
        </table>
        <div class="doc-title">
            Bulletin de Notes — {{ $bulletin->period?->name ?? $bulletin->periode }}
        </div>
    </div>

    {{-- ══════════════════════════════════════════
         IDENTITÉ DE L'ÉLÈVE
    ══════════════════════════════════════════ --}}
    <div class="section-title">Identité de l'élève</div>
    <table class="identity-table">
        <tr>
            <td class="lbl">Nom &amp; Prénoms</td>
            <td><strong>{{ strtoupper($bulletin->eleve?->nom ?? '—') }} {{ $bulletin->eleve?->prenom ?? '' }}</strong></td>
            <td class="lbl">Matricule</td>
            <td>{{ $bulletin->eleve?->matricule ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Date de naissance</td>
            <td>
                @if($bulletin->eleve?->date_naissance)
                    {{ \Carbon\Carbon::parse($bulletin->eleve->date_naissance)->format('d/m/Y') }}
                    @if($bulletin->eleve->lieu_naissance) à {{ $bulletin->eleve->lieu_naissance }} @endif
                @else —
                @endif
            </td>
            <td class="lbl">Sexe</td>
            <td>{{ $bulletin->eleve?->sexe === 'M' ? 'Masculin' : ($bulletin->eleve?->sexe === 'F' ? 'Féminin' : '—') }}</td>
        </tr>
        <tr>
            <td class="lbl">Classe</td>
            <td><strong>{{ $bulletin->eleve?->classe?->nom ?? '—' }}</strong></td>
            <td class="lbl">Effectif de la classe</td>
            <td>{{ $ranking['total'] > 0 ? $ranking['total'] . ' élève(s)' : '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Période</td>
            <td>{{ $bulletin->period?->name ?? $bulletin->periode }}</td>
            <td class="lbl">Professeur principal</td>
            <td>—</td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════
         TABLEAU DES NOTES PAR MATIÈRE
    ══════════════════════════════════════════ --}}
    <div class="section-title">Résultats par matière</div>

    @if($subjectLines->isEmpty())
    <p style="padding:5px 7px; font-size:8pt; color:#888; border:1px solid #eee; margin-bottom:6px;">
        Aucune note enregistrée pour cette période.
    </p>
    @else
    <table class="notes-table">
        <colgroup>
            <col style="width:24%;">
            <col style="width:7%;">
            <col style="width:9%;">
            <col style="width:9%;">
            <col style="width:9%;">
            <col style="width:8%;">
            <col style="width:8%;">
            <col style="width:8%;">
            <col style="width:18%;">
        </colgroup>
        <thead>
            <tr>
                <th class="th-left">Matière</th>
                <th>Coeff.</th>
                <th>Note /20</th>
                <th>Points</th>
                <th>Rang</th>
                <th>Min cl.</th>
                <th>Max cl.</th>
                <th>Moy cl.</th>
                <th>Appréciation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($subjectLines as $i => $line)
            @php
                $nc  = $line['note'] >= 14 ? 'note-high' : ($line['note'] >= 10 ? 'note-mid' : 'note-low');
                $row = $i % 2 !== 0 ? 'even-row' : '';
            @endphp
            <tr class="{{ $row }}">
                <td class="td-left">{{ $line['matiere'] }}</td>
                <td>{{ number_format($line['coefficient'], 1) }}</td>
                <td class="{{ $nc }}">{{ number_format($line['note'], 2) }}</td>
                <td>{{ number_format($line['points'], 2) }}</td>
                <td>
                    @if($line['rang_classe'] !== null)
                        {{ $line['rang_classe'] }}/{{ $line['total_classe'] }}
                    @else —
                    @endif
                </td>
                <td>{{ $line['min_classe'] !== null ? number_format($line['min_classe'], 2) : '—' }}</td>
                <td>{{ $line['max_classe'] !== null ? number_format($line['max_classe'], 2) : '—' }}</td>
                <td>{{ $line['moy_classe'] !== null ? number_format($line['moy_classe'], 2) : '—' }}</td>
                <td class="td-left" style="font-size:7.5pt;">{{ $line['appreciation'] }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td class="td-left"><strong>TOTAL</strong></td>
                <td>{{ number_format($totals['total_coefficients'], 1) }}</td>
                <td colspan="2">{{ number_format($totals['total_points'], 2) }} pts</td>
                <td colspan="5"></td>
            </tr>
        </tfoot>
    </table>
    @endif

    {{-- ══════════════════════════════════════════
         BILAN GÉNÉRAL + DÉCISION
    ══════════════════════════════════════════ --}}
    <div class="section-title">Bilan général</div>
    <table class="summary-table">
        <tr>
            <td class="sum-left">
                <table class="kpi-table">
                    <tr>
                        <td class="kpi-lbl">Moyenne générale :</td>
                        <td class="kpi-val">
                            @php $ac = $generalAverage >= 14 ? 'note-high' : ($generalAverage >= 10 ? 'note-mid' : 'note-low'); @endphp
                            <strong class="{{ $ac }}">{{ number_format($generalAverage, 2) }} / 20</strong>
                        </td>
                    </tr>
                    <tr>
                        <td class="kpi-lbl">Rang dans la classe :</td>
                        <td class="kpi-val">
                            @if($ranking['rank'] && $ranking['total'])
                                <strong>{{ $ranking['rank'] }}e</strong> / {{ $ranking['total'] }}
                            @else —
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="kpi-lbl">Mention :</td>
                        <td class="kpi-val">
                            @php $mc = $generalAverage >= 14 ? '' : ($generalAverage >= 10 ? 'mid' : 'low'); @endphp
                            <span class="mention-badge {{ $mc }}">{{ $mention }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="kpi-lbl" style="vertical-align:top;">Appréciation conseil :</td>
                        <td class="kpi-val" style="font-style:italic;font-size:7.5pt;color:#555;">
                            {{ $bulletin->appreciations ?: '—' }}
                        </td>
                    </tr>
                </table>
            </td>
            <td class="sum-right">
                <div style="font-weight:700; font-size:8pt; color:#1a2a4a; margin-bottom:5px; text-transform:uppercase;">
                    Décision du conseil
                </div>
                @if($isFinal && $decision)
                    <div class="decision-box d-{{ $decision }}">
                        @switch($decision)
                            @case('admis')      ADMIS(E)      @break
                            @case('ajourné')    AJOURNÉ(E)    @break
                            @case('redoublant') REDOUBLANT(E) @break
                        @endswitch
                    </div>
                @else
                    <div class="decision-box d-pending">
                        — prononcée au bulletin du dernier trimestre
                    </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════
         VIE SCOLAIRE
    ══════════════════════════════════════════ --}}
    <div class="section-title">Vie scolaire</div>
    <table class="school-life-table">
        <colgroup>
            <col style="width:20%;">
            <col style="width:22%;">
            <col style="width:18%;">
            <col style="width:15%;">
            <col style="width:25%;">
        </colgroup>
        <thead>
            <tr>
                <th>Absences justifiées</th>
                <th>Absences non justifiées</th>
                <th>Total absences</th>
                <th>Retards</th>
                <th>Conduite / Discipline</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $absences['justifiees'] }}</td>
                <td>{{ $absences['non_justifiees'] }}</td>
                <td>{{ $absences['total'] }}</td>
                <td>{{ $absences['retards'] }}</td>
                <td class="td-left">—</td>
            </tr>
        </tbody>
    </table>

    {{-- ══════════════════════════════════════════
         ZONE DE SIGNATURES
    ══════════════════════════════════════════ --}}
    <table class="signature-table">
        <tr>
            <td class="sig-cell">
                <span class="sig-title">Le Professeur principal</span>
                <div class="sig-line"></div>
                <span class="sig-name">Signature &amp; cachet</span>
            </td>
            <td class="sig-cell">
                <span class="sig-title">Le Directeur / Principal</span>
                <div class="sig-line"></div>
                <span class="sig-name">Signature &amp; cachet</span>
            </td>
            <td class="sig-cell">
                <span class="sig-title">Le Parent / Tuteur légal</span>
                <div class="sig-line"></div>
                <span class="sig-name">Lu et approuvé</span>
            </td>
        </tr>
    </table>

    {{-- ══════════════════════════════════════════
         PIED DE PAGE — ANTI-FALSIFICATION
    ══════════════════════════════════════════ --}}
    <table class="security-table">
        <tr>
            <td class="sec-left">
                <div class="uid-label">Identifiant bulletin :</div>
                <div class="uid-value">{{ $bulletin->bulletin_uid ?? '—' }}</div>
                <div class="hmac-label">Signature cryptographique (HMAC-SHA256) :</div>
                <div class="hmac-value">{{ $bulletin->hmac_signature ? substr($bulletin->hmac_signature, 0, 40) . '…' : '—' }}</div>
                <div class="verify-url">Vérification : {{ $verifyUrl }}</div>
                <div class="gen-info">
                    Généré le {{ $bulletin->generated_at ? $bulletin->generated_at->format('d/m/Y à H:i') : now()->format('d/m/Y à H:i') }}
                    @if($bulletin->generatedBy) par {{ $bulletin->generatedBy->name }} @endif
                </div>
            </td>
            <td class="sec-right">
                @if($qrCodeBase64)
                    <img class="qr-img" src="data:image/png;base64,{{ $qrCodeBase64 }}" alt="QR vérification">
                    <div class="qr-scan">Scanner pour vérifier</div>
                @else
                    <div style="width:80px;height:80px;border:1px dashed #ccc;text-align:center;line-height:80px;font-size:6pt;color:#aaa;">QR vérif.</div>
                @endif
            </td>
        </tr>
    </table>

</div>
</body>
</html>
