@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0">Comparateur de versions du planning</h2>
            <small class="text-muted">{{ $timetable->name }}</small>
        </div>
        <a href="{{ route('timetables.show', $timetable) }}" class="btn btn-outline-secondary">Retour planning</a>
    </div>

    <form method="GET" action="{{ route('timetables.versions.compare', $timetable) }}" class="card border-0 shadow-sm p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Version de reference (gauche)</label>
                <select name="left_version_id" class="form-select">
                    @foreach($versions as $v)
                        <option value="{{ $v->id }}" @selected((int)$left->id === (int)$v->id)>
                            V{{ $v->version_no }} · {{ $v->event_type }} · {{ $v->created_at?->format('d/m H:i') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Version comparee (droite)</label>
                <select name="right_version_id" class="form-select">
                    @foreach($versions as $v)
                        <option value="{{ $v->id }}" @selected((int)$right->id === (int)$v->id)>
                            V{{ $v->version_no }} · {{ $v->event_type }} · {{ $v->created_at?->format('d/m H:i') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Comparer</button>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Gauche · V{{ $left->version_no }}</div>
                <div class="card-body small">
                    <div><strong>Evenement:</strong> <code>{{ $left->event_type }}</code></div>
                    <div><strong>Libelle:</strong> {{ $left->label ?? '-' }}</div>
                    <div><strong>Date:</strong> {{ $left->created_at?->format('d/m/Y H:i:s') }}</div>
                    <div><strong>Par:</strong> {{ $left->creator?->email ?? 'systeme' }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Droite · V{{ $right->version_no }}</div>
                <div class="card-body small">
                    <div><strong>Evenement:</strong> <code>{{ $right->event_type }}</code></div>
                    <div><strong>Libelle:</strong> {{ $right->label ?? '-' }}</div>
                    <div><strong>Date:</strong> {{ $right->created_at?->format('d/m/Y H:i:s') }}</div>
                    <div><strong>Par:</strong> {{ $right->creator?->email ?? 'systeme' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Diff metadonnees du planning</div>
        <div class="card-body">
            @if(empty($diff['timetable_meta']))
                <div class="text-muted">Aucune difference de metadonnees.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Champ</th><th>Avant</th><th>Apres</th></tr></thead>
                        <tbody>
                            @foreach($diff['timetable_meta'] as $field => $change)
                                <tr>
                                    <td><code>{{ $field }}</code></td>
                                    <td>{{ is_scalar($change['before']) || $change['before'] === null ? var_export($change['before'], true) : json_encode($change['before']) }}</td>
                                    <td>{{ is_scalar($change['after']) || $change['after'] === null ? var_export($change['after'], true) : json_encode($change['after']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @foreach(['entries' => 'Seances', 'exceptions' => 'Exceptions', 'replacements' => 'Remplacements'] as $key => $label)
        @php $section = $diff[$key] ?? ['added'=>[], 'removed'=>[], 'changed'=>[]]; @endphp
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>{{ $label }}</span>
                <span class="small text-muted">
                    +{{ count($section['added'] ?? []) }} / -{{ count($section['removed'] ?? []) }} / ~{{ count($section['changed'] ?? []) }}
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-4">
                        <h6 class="text-success">Ajoutes</h6>
                        @if(empty($section['added']))
                            <div class="text-muted small">Aucun.</div>
                        @else
                            @foreach($section['added'] as $row)
                                <pre class="small bg-light border rounded p-2 mb-2">{{ json_encode($row, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                            @endforeach
                        @endif
                    </div>
                    <div class="col-lg-4">
                        <h6 class="text-danger">Supprimes</h6>
                        @if(empty($section['removed']))
                            <div class="text-muted small">Aucun.</div>
                        @else
                            @foreach($section['removed'] as $row)
                                <pre class="small bg-light border rounded p-2 mb-2">{{ json_encode($row, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                            @endforeach
                        @endif
                    </div>
                    <div class="col-lg-4">
                        <h6 class="text-primary">Modifies</h6>
                        @if(empty($section['changed']))
                            <div class="text-muted small">Aucun.</div>
                        @else
                            @foreach($section['changed'] as $row)
                                <div class="border rounded p-2 mb-2">
                                    <div class="small fw-semibold mb-2">ID {{ $row['id'] }}</div>
                                    <pre class="small bg-light border rounded p-2 mb-0">{{ json_encode($row['changes'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection

