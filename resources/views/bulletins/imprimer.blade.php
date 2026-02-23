<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulletin — {{ $bulletin->eleve?->nom }} {{ $bulletin->eleve?->prenom }}</title>
    <style>
        /* ── Reset ── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #111;
            background: #f5f5f5;
        }

        /* ── Screen wrapper ── */
        .screen-bar {
            background: #1a2a4a;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .screen-bar h6 { margin: 0; font-size: 14px; font-weight: 700; }
        .screen-bar .btn-print {
            background: #fff;
            color: #1a2a4a;
            border: none;
            border-radius: 6px;
            padding: 6px 16px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
        }
        .screen-bar .btn-print:hover { background: #e8edf5; }
        .screen-bar a.btn-back {
            color: #adb5bd;
            font-size: 12px;
            text-decoration: none;
        }
        .screen-bar a.btn-back:hover { color: #fff; }

        .page-wrapper {
            max-width: 794px; /* A4 à 96 dpi : 210mm × 96/25.4 ≈ 794 px */
            margin: 20px auto;
            background: #fff;
            box-shadow: 0 4px 30px rgba(0,0,0,.15);
            border-radius: 4px;
            overflow: hidden;
        }

        /* ── A4 content ── */
        .bulletin-page {
            padding: 18mm 16mm 14mm;
        }

        /* ── Header institutionnel ── */
        .header-wrap {
            border: 2px solid #1a2a4a;
            border-radius: 4px;
            margin-bottom: 10px;
            padding: 8px 12px;
        }
        .header-top {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 6px;
        }
        .header-logo-box {
            width: 64px;
            height: 64px;
            border: 1px solid #ccc;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 7px;
            color: #aaa;
            text-align: center;
            flex-shrink: 0;
        }
        .header-center { flex: 1; text-align: center; }
        .header-year { width: 110px; text-align: right; font-size: 8px; color: #555; flex-shrink: 0; }

        .republic  { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
        .ministry  { font-size: 8px; color: #555; margin-top: 1px; }
        .school-name {
            font-size: 15px;
            font-weight: 700;
            color: #1a2a4a;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .doc-title {
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1a2a4a;
            border-top: 1.5px solid #1a2a4a;
            border-bottom: 1.5px solid #1a2a4a;
            padding: 4px 0;
            margin-top: 6px;
        }

        /* ── Section title ── */
        .sec-title {
            background: #1a2a4a;
            color: #fff;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .6px;
            padding: 3px 8px;
            margin-bottom: 0;
        }

        /* ── Identity ── */
        .id-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; border: 1px solid #bbb; }
        .id-table td { border: 1px solid #ccc; padding: 4px 8px; font-size: 10px; vertical-align: middle; }
        .id-table .lbl { background: #f0f4fa; font-weight: 700; width: 145px; color: #1a2a4a; white-space: nowrap; }

        /* ── Notes table ── */
        .notes-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9px; }
        .notes-table th {
            background: #1a2a4a; color: #fff;
            padding: 4px 5px; text-align: center;
            border: 1px solid #0d1f40; font-size: 8px;
        }
        .notes-table th.tl { text-align: left; }
        .notes-table td { border: 1px solid #ccc; padding: 3px 5px; text-align: center; vertical-align: middle; }
        .notes-table td.tl { text-align: left; }
        .notes-table tr:nth-child(even) td { background: #f7f9fc; }
        .notes-table tr.total td { background: #e8edf5; font-weight: 700; border-top: 2px solid #1a2a4a; }
        .hi  { color: #27ae60; font-weight: 700; }
        .mid { color: #e67e22; }
        .lo  { color: #c0392b; font-weight: 700; }

        /* ── Summary ── */
        .summary { display: flex; gap: 12px; margin-bottom: 8px; }
        .sum-left { flex: 1; border: 1px solid #1a2a4a; border-radius: 4px; padding: 8px 10px; }
        .sum-right { width: 200px; border: 1px solid #1a2a4a; border-radius: 4px; padding: 8px 10px; background: #f7f9fc; }

        .kv { display: flex; gap: 6px; margin-bottom: 4px; font-size: 10px; align-items: baseline; }
        .kv-l { font-weight: 700; color: #1a2a4a; white-space: nowrap; min-width: 145px; }
        .kv-v { }

        .mention {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 10px;
        }
        .m-tb { background: #e8f5e9; color: #1b5e20; border: 1px solid #81c784; }
        .m-bi { background: #e3f2fd; color: #0d47a1; border: 1px solid #64b5f6; }
        .m-ab { background: #f3e5f5; color: #4a148c; border: 1px solid #ce93d8; }
        .m-pa { background: #fff8e1; color: #7b5800; border: 1px solid #ffd54f; }
        .m-ad { background: #e8f5e9; color: #1b5e20; border: 1px solid #81c784; }
        .m-in { background: #fdecea; color: #b71c1c; border: 1px solid #ef9a9a; }

        .decision-box {
            margin-top: 8px;
            padding: 6px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 11px;
            text-align: center;
        }
        .d-admis      { background: #e8f5e9; color: #1b5e20; border: 1.5px solid #43a047; }
        .d-ajourne    { background: #fff8e1; color: #7b5800; border: 1.5px solid #ffb300; }
        .d-redoublant { background: #fdecea; color: #b71c1c; border: 1.5px solid #e53935; }
        .d-pending    { background: #f0f4fa; color: #888; border: 1px dashed #aaa; font-weight: normal; font-size: 8px; font-style: italic; }

        /* ── School life ── */
        .life-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10px; }
        .life-table th { background: #1a2a4a; color: #fff; padding: 4px 8px; text-align: left; border: 1px solid #0d1f40; }
        .life-table td { border: 1px solid #ccc; padding: 4px 8px; }
        .life-table td.num { text-align: center; font-weight: 700; }

        /* ── Signatures ── */
        .sig-row { display: flex; gap: 10px; margin-top: 10px; }
        .sig-cell { flex: 1; text-align: center; border: 1px solid #ccc; border-radius: 4px; padding: 5px; }
        .sig-title { font-size: 9px; font-weight: 700; color: #1a2a4a; margin-bottom: 24px; }
        .sig-line { border-top: 1px solid #999; margin: 0 12px; }
        .sig-note { font-size: 7.5px; color: #888; margin-top: 2px; }

        /* ── Security footer ── */
        .sec-footer {
            display: flex;
            gap: 12px;
            margin-top: 10px;
            border-top: 1.5px solid #1a2a4a;
            padding-top: 8px;
        }
        .sec-text { flex: 1; }
        .sec-qr { width: 90px; text-align: center; flex-shrink: 0; }
        .sec-qr img { width: 80px; height: 80px; }
        .sec-qr .qr-ph {
            width: 80px; height: 80px;
            border: 1px dashed #ccc;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 7px; color: #aaa;
        }

        .uid-lbl { font-size: 7.5px; font-weight: 700; color: #1a2a4a; }
        .uid-val { font-size: 7px; font-family: monospace; color: #333; word-break: break-all; }
        .hmac-lbl { font-size: 6px; color: #aaa; margin-top: 2px; }
        .hmac-val { font-size: 5.5px; font-family: monospace; color: #bbb; word-break: break-all; }
        .verify   { font-size: 7px; color: #1a2a4a; margin-top: 3px; }
        .geninfo  { font-size: 6.5px; color: #888; margin-top: 2px; }

        /* ── Print ── */
        @media print {
            body { background: #fff; font-size: 10px; }
            .screen-bar { display: none !important; }
            /* Supprime max-width écran — la page imprimée prend toute la largeur A4 */
            .page-wrapper { margin: 0; box-shadow: none; border-radius: 0; max-width: none; width: 100%; overflow: visible; }
            /* Marges identiques au PDF (@page du PDF : 12mm 14mm 10mm 14mm) */
            .bulletin-page { padding: 12mm 14mm 10mm; }
            @page { size: A4 portrait; margin: 0; }
        }
    </style>
</head>
<body>

    {{-- Barre actions écran --}}
    <div class="screen-bar" id="screen-bar">
        <div>
            <h6><i>&#x1F4C4;</i> Bulletin officiel — Aperçu avant impression</h6>
            <a class="btn-back" href="{{ route('bulletins.show', $bulletin) }}">&#8592; Retour à la fiche</a>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <a href="{{ route('bulletins.exportPdf', $bulletin) }}" style="color:#fff;font-size:12px;text-decoration:none;border:1px solid #fff;border-radius:4px;padding:5px 12px;">
                &#128229; Télécharger PDF
            </a>
            <button class="btn-print" onclick="window.print()">&#x1F5A8; Imprimer</button>
        </div>
    </div>

    <div class="page-wrapper">
    <div class="bulletin-page">

        {{-- ── EN-TÊTE ── --}}
        <div class="header-wrap">
            <div class="header-top">
                <div class="header-logo-box">LOGO<br>ÉTABL.</div>
                <div class="header-center">
                    @php $tenant = $bulletin->eleve?->tenant ?? \App\Models\Tenant::find($bulletin->tenant_id); @endphp
                    <div class="republic">République</div>
                    <div class="ministry">Ministère de l'Éducation Nationale</div>
                    <div class="school-name">{{ $tenant?->nom ?? 'Établissement Scolaire' }}</div>
                </div>
                <div class="header-year">
                    Année scolaire<br>
                    <strong>{{ $bulletin->period?->schoolYear?->name ?? ($bulletin->period?->name ?? $bulletin->periode) }}</strong>
                </div>
            </div>
            <div class="doc-title">
                Bulletin de Notes — {{ $bulletin->period?->name ?? $bulletin->periode }}
            </div>
        </div>

        {{-- ── IDENTITÉ ── --}}
        <div class="sec-title">Identité de l'élève</div>
        <table class="id-table">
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
                <td class="lbl">Effectif classe</td>
                <td>{{ $ranking['total'] > 0 ? $ranking['total'] . ' élève(s)' : '—' }}</td>
            </tr>
        </table>

        {{-- ── NOTES PAR MATIÈRE ── --}}
        <div class="sec-title">Résultats par matière</div>

        @if($subjectLines->isEmpty())
        <p style="padding:6px 8px;font-size:9px;color:#888;border:1px solid #eee;margin-bottom:8px;">
            Aucune note enregistrée pour cette période.
        </p>
        @else
        <table class="notes-table">
            <thead>
                <tr>
                    <th class="tl" style="width:26%;">Matière</th>
                    <th style="width:7%;">Coeff.</th>
                    <th style="width:9%;">Note /20</th>
                    <th style="width:9%;">Points</th>
                    <th style="width:9%;">Rang cl.</th>
                    <th style="width:8%;">Min cl.</th>
                    <th style="width:8%;">Max cl.</th>
                    <th style="width:8%;">Moy cl.</th>
                    <th style="width:16%;">Appréciation</th>
                </tr>
            </thead>
            <tbody>
                @foreach($subjectLines as $line)
                @php $nc = $line['note'] >= 14 ? 'hi' : ($line['note'] >= 10 ? 'mid' : 'lo'); @endphp
                <tr>
                    <td class="tl">{{ $line['matiere'] }}</td>
                    <td>{{ number_format($line['coefficient'], 1) }}</td>
                    <td class="{{ $nc }}">{{ number_format($line['note'], 2) }}</td>
                    <td>{{ number_format($line['points'], 2) }}</td>
                    <td>
                        @if($line['rang_classe'] !== null)
                            {{ $line['rang_classe'] }}<sup>e</sup>/{{ $line['total_classe'] }}
                        @else —
                        @endif
                    </td>
                    <td>{{ $line['min_classe'] !== null ? number_format($line['min_classe'], 2) : '—' }}</td>
                    <td>{{ $line['max_classe'] !== null ? number_format($line['max_classe'], 2) : '—' }}</td>
                    <td>{{ $line['moy_classe'] !== null ? number_format($line['moy_classe'], 2) : '—' }}</td>
                    <td class="tl" style="font-size:8px;">{{ $line['appreciation'] }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total">
                    <td class="tl">TOTAL</td>
                    <td>{{ number_format($totals['total_coefficients'], 1) }}</td>
                    <td colspan="2">{{ number_format($totals['total_points'], 2) }} pts</td>
                    <td colspan="5"></td>
                </tr>
            </tfoot>
        </table>
        @endif

        {{-- ── BILAN GÉNÉRAL ── --}}
        <div class="sec-title">Bilan général</div>
        <div class="summary">
            <div class="sum-left">
                @php $ac = $generalAverage >= 14 ? 'hi' : ($generalAverage >= 10 ? 'mid' : 'lo'); @endphp
                <div class="kv">
                    <span class="kv-l">Moyenne générale :</span>
                    <span class="kv-v {{ $ac }}"><strong>{{ number_format($generalAverage, 2) }} / 20</strong></span>
                </div>
                <div class="kv">
                    <span class="kv-l">Rang dans la classe :</span>
                    <span class="kv-v">
                        @if($ranking['rank'] && $ranking['total'])
                            <strong>{{ $ranking['rank'] }}<sup>e</sup></strong> / {{ $ranking['total'] }}
                        @else —
                        @endif
                    </span>
                </div>
                <div class="kv">
                    <span class="kv-l">Mention :</span>
                    <span class="kv-v">
                        @php
                            $mc = match(true) {
                                $generalAverage >= 18 => 'm-tb',
                                $generalAverage >= 16 => 'm-bi',
                                $generalAverage >= 14 => 'm-ab',
                                $generalAverage >= 12 => 'm-pa',
                                $generalAverage >= 10 => 'm-ad',
                                default               => 'm-in',
                            };
                        @endphp
                        <span class="mention {{ $mc }}">{{ $mention }}</span>
                    </span>
                </div>
                <div class="kv" style="align-items:flex-start;">
                    <span class="kv-l">Appréciation conseil :</span>
                    <span class="kv-v" style="font-style:italic;font-size:9px;color:#555;">
                        {{ $bulletin->appreciations ?: '—' }}
                    </span>
                </div>
            </div>
            <div class="sum-right">
                <div style="font-weight:700;font-size:8px;color:#1a2a4a;text-transform:uppercase;margin-bottom:6px;">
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
            </div>
        </div>

        {{-- ── VIE SCOLAIRE ── --}}
        <div class="sec-title">Vie scolaire</div>
        <table class="life-table">
            <thead>
                <tr>
                    <th>Absences justifiées</th>
                    <th>Absences non justifiées</th>
                    <th>Total absences</th>
                    <th>Retards</th>
                    <th>Conduite</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="num">{{ $absences['justifiees'] }}</td>
                    <td class="num">{{ $absences['non_justifiees'] }}</td>
                    <td class="num">{{ $absences['total'] }}</td>
                    <td class="num">{{ $absences['retards'] }}</td>
                    <td style="font-style:italic;font-size:9px;color:#666;">—</td>
                </tr>
            </tbody>
        </table>

        {{-- ── SIGNATURES ── --}}
        <div class="sig-row">
            <div class="sig-cell">
                <div class="sig-title">Le Professeur principal</div>
                <div class="sig-line"></div>
                <div class="sig-note">Signature &amp; cachet</div>
            </div>
            <div class="sig-cell">
                <div class="sig-title">Le Directeur / Principal</div>
                <div class="sig-line"></div>
                <div class="sig-note">Signature &amp; cachet</div>
            </div>
            <div class="sig-cell">
                <div class="sig-title">Le Parent / Tuteur légal</div>
                <div class="sig-line"></div>
                <div class="sig-note">Lu et approuvé</div>
            </div>
        </div>

        {{-- ── ANTI-FALSIFICATION ── --}}
        <div class="sec-footer">
            <div class="sec-text">
                <div class="uid-lbl">Identifiant bulletin :</div>
                <div class="uid-val">{{ $bulletin->bulletin_uid ?? '—' }}</div>
                <div class="hmac-lbl">Signature cryptographique (HMAC-SHA256) :</div>
                <div class="hmac-val">{{ $bulletin->hmac_signature ? substr($bulletin->hmac_signature, 0, 32) . '…' : '—' }}</div>
                <div class="verify">Vérification : {{ $verifyUrl }}</div>
                <div class="geninfo">
                    Généré le {{ $bulletin->generated_at ? $bulletin->generated_at->format('d/m/Y à H:i') : now()->format('d/m/Y à H:i') }}
                    @if($bulletin->generatedBy) par {{ $bulletin->generatedBy->name }} @endif
                </div>
            </div>
            <div class="sec-qr">
                @if($qrCodeBase64)
                    <img src="data:image/png;base64,{{ $qrCodeBase64 }}" alt="QR vérification">
                    <div style="font-size:6px;color:#888;margin-top:2px;">Scanner pour vérifier</div>
                @else
                    <div class="qr-ph">QR<br>vérif.</div>
                @endif
            </div>
        </div>

    </div>
    </div>

</body>
</html>
