<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h2 { margin: 0 0 4px; font-size: 16px; }
        .muted { color: #666; font-size: 10px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #ccc; padding: 4px; vertical-align: top; }
        th { background: #f0f0f0; }
        .slot { width: 100px; font-weight: bold; }
        .cell-item { border: 1px solid #ddd; margin-bottom: 4px; padding: 3px; }
        .small { font-size: 9px; color: #555; }
        .badge { display: inline-block; padding: 1px 4px; border: 1px solid #999; font-size: 8px; margin-top: 2px; }
    </style>
</head>
<body>
    <h2>{{ $title }}</h2>
    <div class="muted">
        {{ $entityLabel ?? '' }}
        @if(!empty($selectedTimetable)) | Planning: {{ $selectedTimetable->name }} ({{ strtoupper($selectedTimetable->status) }}) @endif
        @if(!empty($dateContext['selected_date'])) | Date de reference: {{ $dateContext['selected_date'] }} @endif
    </div>

    <table>
        <thead>
            <tr>
                <th class="slot">Creneau</th>
                @foreach($days as $dayLabel)
                    <th>{{ $dayLabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($timeSlots as $slot)
                <tr>
                    <td class="slot">{{ $slot->label }}<div class="small">{{ substr($slot->start_time,0,5) }}-{{ substr($slot->end_time,0,5) }}</div></td>
                    @foreach(array_keys($days) as $dayNumber)
                        <td>
                            @foreach(($grid[$slot->id][$dayNumber] ?? []) as $cell)
                                <div class="cell-item">
                                    <div><strong>{{ $cell['subject'] ?? '-' }}</strong></div>
                                    <div class="small">{{ ($cell['start'] ?? '') }} - {{ ($cell['end'] ?? '') }}</div>
                                    @if(!empty($cell['classe']))<div class="small">Classe: {{ $cell['classe'] }}</div>@endif
                                    @if(!empty($cell['enseignant']))<div class="small">Prof: {{ $cell['enseignant'] }}</div>@endif
                                    @if(!empty($cell['salle']))<div class="small">Salle: {{ $cell['salle'] }}</div>@endif
                                    <span class="badge">
                                        @if(!empty($cell['is_exception_notice'])) EXCEPTION
                                        @elseif(!empty($cell['legacy'])) LEGACY
                                        @else {{ strtoupper($cell['status'] ?? 'DRAFT') }} @endif
                                    </span>
                                    @if(!empty($cell['is_replacement']))<span class="badge">REMPLACEMENT</span>@endif
                                    @foreach(($cell['tags'] ?? []) as $tag)
                                        <span class="badge">{{ $tag['label'] ?? 'Tag' }}</span>
                                    @endforeach
                                </div>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

