<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Export des matieres</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { margin: 0 0 10px 0; font-size: 18px; }
        .meta { margin-bottom: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Liste des matieres</h1>
    <div class="meta">Genere le {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Tenant</th>
            <th>Nom</th>
            <th>Code</th>
            <th>Coeff.</th>
            <th>Description</th>
            <th>Cree le</th>
            <th>Maj le</th>
        </tr>
        </thead>
        <tbody>
        @forelse($matieres as $matiere)
            <tr>
                <td>{{ $matiere->id }}</td>
                <td>{{ $matiere->tenant_id }}</td>
                <td>{{ $matiere->nom }}</td>
                <td>{{ $matiere->code }}</td>
                <td>{{ $matiere->coefficient }}</td>
                <td>{{ $matiere->description }}</td>
                <td>{{ optional($matiere->created_at)->format('d/m/Y H:i') }}</td>
                <td>{{ optional($matiere->updated_at)->format('d/m/Y H:i') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">Aucune matiere trouvee.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
