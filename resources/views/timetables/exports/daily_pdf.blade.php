<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h2 { margin: 0 0 4px; font-size: 16px; }
        .muted { color: #666; font-size: 10px; margin-bottom: 10px; }
        .slot { border: 1px solid #ccc; margin-bottom: 8px; }
        .slot-header { background: #f0f0f0; padding: 5px; font-weight: bold; }
        .slot-body { padding: 6px; }
        .item { border: 1px solid #ddd; padding: 4px; margin-bottom: 4px; }
        .small { font-size: 9px; color: #555; }
        .badge { display: inline-block; padding: 1px 4px; border: 1px solid #999; font-size: 8px; margin-right: 4px; }
    </style>
</head>
<body>
    <h2>{{ $title }}</h2>
    <div class="muted">
        {{ $entityLabel ?? '' }}
        @if(!empty($selectedTimetable)) | Planning: {{ $selectedTimetable->name }} ({{ strtoupper($selectedTimetable->status) }}) @endif
        @if(!empty($dateContext['selected_date'])) | Date: {{ $dateContext['selected_date'] }} @endif
    </div>

    @foreach($dailyRows as $row)
        <div class="slot">
            <div class="slot-header">
                {{ $row['slot']->label }} ({{ substr($row['slot']->start_time,0,5) }}-{{ substr($row['slot']->end_time,0,5) }})
            </div>
            <div class="slot-body">
                @forelse(($row['cells'] ?? []) as $cell)
                    <div class="item">
                        <div><strong>{{ $cell['subject'] ?? '-' }}</strong></div>
                        <div class="small">{{ ($cell['start'] ?? '') }} - {{ ($cell['end'] ?? '') }}</div>
                        @if(!empty($cell['classe']))<div class="small">Classe: {{ $cell['classe'] }}</div>@endif
                        @if(!empty($cell['enseignant']))<div class="small">Prof: {{ $cell['enseignant'] }}</div>@endif
                        @if(!empty($cell['salle']))<div class="small">Salle: {{ $cell['salle'] }}</div>@endif
                        <div>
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
                        @if(!empty($cell['replacement_reason']))<div class="small">Motif remplacement: {{ $cell['replacement_reason'] }}</div>@endif
                    </div>
                @empty
                    <div class="small">Libre</div>
                @endforelse
            </div>
        </div>
    @endforeach
</body>
</html>

