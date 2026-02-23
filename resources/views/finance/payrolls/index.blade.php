@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Bulletins de paie enseignants</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('teacher-payroll-profiles.index') }}" class="btn btn-outline-secondary">Profils</a>
      <a href="{{ route('salary-advances.index') }}" class="btn btn-outline-secondary">Avances</a>
      <a href="{{ route('payrolls.create') }}" class="btn btn-primary">Generer bulletin</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <form method="GET" class="row g-2 mb-3"><div class="col-md-4"><select name="status" class="form-select"><option value="">Tous statuts</option>@foreach(['validated','partial','paid','cancelled','draft'] as $s)<option value="{{ $s }}" @selected($status===$s)>{{ $s }}</option>@endforeach</select></div><div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">Filtrer</button><a href="{{ route('payrolls.index') }}" class="btn btn-outline-secondary">Reset</a></div></form>
  <div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Periode</th><th>Numero</th><th>Enseignant</th><th>Net</th><th>Paye</th><th>Reste</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
    @forelse($payrolls as $p)
      <tr>
        <td>{{ str_pad($p->period_month,2,'0',STR_PAD_LEFT) }}/{{ $p->period_year }}</td>
        <td>{{ $p->number }}</td>
        <td>{{ $p->enseignant?->nom }} {{ $p->enseignant?->prenom }}</td>
        <td>{{ number_format((float)$p->net_amount,0,',',' ') }} CFA</td>
        <td class="text-success">{{ number_format((float)$p->paid_amount,0,',',' ') }} CFA</td>
        <td class="text-danger">{{ number_format((float)$p->remaining_amount,0,',',' ') }} CFA</td>
        <td>{{ $p->status }}</td>
        <td><a href="{{ route('payrolls.show', $p) }}" class="btn btn-sm btn-outline-primary">Voir</a></td>
      </tr>
    @empty
      <tr><td colspan="8" class="text-center text-muted">Aucun bulletin de paie.</td></tr>
    @endforelse
    </tbody></table>
  </div><div class="card-footer bg-white">{{ $payrolls->withQueryString()->links() }}</div></div>
</div>
@endsection

