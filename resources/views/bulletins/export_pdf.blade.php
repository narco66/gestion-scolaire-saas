<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin {{ $bulletin->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        .header { margin-bottom: 16px; }
        .title { font-size: 20px; font-weight: 700; margin-bottom: 6px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { border: 1px solid #d1d5db; padding: 8px; vertical-align: top; }
        .label { width: 35%; font-weight: 600; background: #f3f4f6; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Bulletin scolaire</div>
        <div class="muted">Généré le {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <table>
        <tr>
            <td class="label">Élève</td>
            <td>{{ $bulletin->eleve?->nom }} {{ $bulletin->eleve?->prenom }}</td>
        </tr>
        <tr>
            <td class="label">Classe</td>
            <td>{{ $bulletin->eleve?->classe?->nom ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Période</td>
            <td>{{ $bulletin->period?->name ?? $bulletin->periode }}</td>
        </tr>
        <tr>
            <td class="label">Moyenne</td>
            <td>{{ number_format((float) $bulletin->moyenne, 2) }}/20</td>
        </tr>
        <tr>
            <td class="label">Rang</td>
            <td>{{ $ranking['rank'] }} / {{ $ranking['total'] }}</td>
        </tr>
        <tr>
            <td class="label">Appréciations</td>
            <td>{{ $bulletin->appreciations ?: 'Aucune appréciation' }}</td>
        </tr>
        <tr>
            <td class="label">Signature</td>
            <td>{{ $bulletin->signature ?: '-' }}</td>
        </tr>
    </table>
</body>
</html>
