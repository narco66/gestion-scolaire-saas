<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Calendrier emplois du temps</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; margin: 14px 0 6px; padding-bottom: 4px; border-bottom: 1px solid #e5e7eb; }
        .muted { color: #6b7280; }
        .meta { margin-bottom: 10px; }
        .meta-row { margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e5e7eb; padding: 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .event-title { font-weight: 700; }
        .subject-cell { border-left: 4px solid #94a3b8; }
        .subject-pill { display: inline-flex; align-items: center; gap: 4px; margin: 0 6px 6px 0; padding: 2px 6px; border: 1px solid #e2e8f0; border-radius: 999px; background: #f8fafc; font-size: 9px; }
        .subject-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
        .badge { display: inline-block; font-size: 9px; padding: 1px 4px; border: 1px solid #cbd5e1; border-radius: 10px; margin-right: 4px; }
        .status-published { background: #dcfce7; border-color: #86efac; }
        .status-draft { background: #fef3c7; border-color: #fcd34d; }
        .status-legacy { background: #e0e7ff; border-color: #a5b4fc; }
        .status-cancelled { background: #fee2e2; border-color: #fca5a5; }
        .small { font-size: 10px; }
        .day-empty { color: #9ca3af; font-style: italic; }
        .legend-wrap { margin: 8px 0 10px; }
    </style>
</head>
<body>
    <h1>Calendrier Emplois du temps</h1>
    <div class="meta">
        <div class="meta-row">
            <span class="muted">Periode affichee:</span>
            {{ $rangeStart->format('d/m/Y') }} - {{ $rangeEndExclusive->copy()->subDay()->format('d/m/Y') }}
        </div>
        <div class="meta-row">
            <span class="muted">Source:</span> {{ strtoupper($dataset['source'] ?? 'v2') }}
            @if(!empty($dataset['timetable']))
                | <span class="muted">Planning:</span> {{ $dataset['timetable']->name }} ({{ strtoupper($dataset['timetable']->status) }})
            @endif
        </div>
        <div class="meta-row">
            <span class="muted">Filtres:</span>
            Vue={{ $filters['view'] ?? 'class' }}
            @if(!empty($filters['classe_id'])) | Classe #{{ $filters['classe_id'] }} @endif
            @if(!empty($filters['enseignant_id'])) | Enseignant #{{ $filters['enseignant_id'] }} @endif
            @if(!empty($filters['salle_id'])) | Salle #{{ $filters['salle_id'] }} @endif
            @if(!empty($filters['matiere_id'])) | Matiere #{{ $filters['matiere_id'] }} @endif
        </div>
        <div class="meta-row"><span class="muted">Genere le:</span> {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    @php
        $subjectPalette = ['#0ea5e9', '#22c55e', '#f97316', '#e11d48', '#8b5cf6', '#14b8a6', '#eab308', '#ef4444', '#3b82f6', '#10b981', '#a855f7', '#f59e0b'];
        $subjectColor = function (?string $label) use ($subjectPalette) {
            $key = trim((string) ($label ?: 'Matiere'));
            $hash = 0;
            for ($i = 0; $i < strlen($key); $i++) {
                $hash = (($hash << 5) - $hash) + ord($key[$i]);
                $hash &= 0x7fffffff;
            }
            return $subjectPalette[$hash % count($subjectPalette)];
        };
        $dates = [];
        $cursor = $rangeStart->copy();
        while ($cursor->lt($rangeEndExclusive)) {
            $dates[] = $cursor->copy();
            $cursor->addDay();
        }
        $legendSubjects = collect($events)
            ->map(fn ($e) => $e['extendedProps']['subject_name'] ?? $e['title'] ?? null)
            ->filter()
            ->unique()
            ->sort()
            ->values();
    @endphp

    @if($legendSubjects->isNotEmpty())
        <div class="legend-wrap">
            <div class="meta-row"><span class="muted">Legende matieres:</span></div>
            @foreach($legendSubjects->take(16) as $subjectLabel)
                <span class="subject-pill">
                    <span class="subject-dot" style="background: {{ $subjectColor($subjectLabel) }}"></span>
                    <span>{{ $subjectLabel }}</span>
                </span>
            @endforeach
            @if($legendSubjects->count() > 16)
                <span class="subject-pill">+{{ $legendSubjects->count() - 16 }} autres</span>
            @endif
        </div>
    @endif

    @foreach($dates as $date)
        @php $dayEvents = $eventsByDay[$date->toDateString()] ?? collect(); @endphp
        <h2>{{ $date->translatedFormat('l d/m/Y') }}</h2>

        @if($dayEvents->isEmpty())
            <div class="day-empty">Aucune seance sur cette journee.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width: 12%;">Horaire</th>
                        <th style="width: 22%;">Matiere / Cours</th>
                        <th style="width: 18%;">Classe</th>
                        <th style="width: 18%;">Enseignant</th>
                        <th style="width: 14%;">Salle</th>
                        <th style="width: 16%;">Statut / Infos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dayEvents as $event)
                        @php
                            $p = $event['extendedProps'] ?? [];
                            $status = (string) ($p['status'] ?? 'draft');
                            $statusClass = 'status-'.preg_replace('/[^a-z]/', '', strtolower($status));
                            $start = \Carbon\Carbon::parse($event['start'])->format('H:i');
                            $end = \Carbon\Carbon::parse($event['end'])->format('H:i');
                            $subjectName = $p['subject_name'] ?? $event['title'] ?? 'Cours';
                            $subjectAccent = $subjectColor($subjectName);
                        @endphp
                        <tr>
                            <td>{{ $start }} - {{ $end }}</td>
                            <td class="subject-cell" style="border-left-color: {{ $subjectAccent }};">
                                <div class="event-title">{{ $subjectName }}</div>
                                @if(!empty($p['group_label']))
                                    <div class="small muted">Groupe: {{ $p['group_label'] }}</div>
                                @endif
                            </td>
                            <td>{{ $p['class_name'] ?? '-' }}</td>
                            <td>{{ $p['teacher_name'] ?? '-' }}</td>
                            <td>{{ $p['room_name'] ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $statusClass }}">{{ strtoupper($status) }}</span>
                                @if(!empty($p['replacement_flag']))
                                    <span class="badge">REMPLACEMENT</span>
                                @endif
                                @if(!empty($p['conflict_flag']))
                                    <span class="badge">CONFLIT</span>
                                @endif
                                @if(!empty($p['replacement_reason']))
                                    <div class="small muted">Motif: {{ $p['replacement_reason'] }}</div>
                                @endif
                                @if(!empty($p['exceptions_summary']))
                                    <div class="small muted">Exceptions: {{ $p['exceptions_summary'] }}</div>
                                @endif
                                @if(!empty($p['notes']))
                                    <div class="small muted">Note: {{ $p['notes'] }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</body>
</html>
