@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Avances sur salaire</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('payrolls.index') }}" class="btn btn-outline-secondary">Paies</a>
      <a href="{{ route('salary-advances.create') }}" class="btn btn-primary">Nouvelle avance</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table table-hover mb-0"><thead class="table-light"><tr><th>Date</th><th>Numero</th><th>Enseignant</th><th>Montant</th><th>Reste</th><th>Statut</th><th>Support</th></tr></thead><tbody>
    @forelse($advances as $a)
      <tr><td>{{ optional($a->advance_date)->format('d/m/Y') }}</td><td>{{ $a->number }}</td><td>{{ $a->enseignant?->nom }} {{ $a->enseignant?->prenom }}</td><td>{{ number_format((float)$a->amount,0,',',' ') }} CFA</td><td>{{ number_format((float)$a->remaining_amount,0,',',' ') }} CFA</td><td>{{ $a->status }}</td><td>{{ $a->cashbox?->name ?? ($a->bankAccount?->bank_name.' - '.$a->bankAccount?->account_name) }}</td></tr>
    @empty
      <tr><td colspan="7" class="text-center text-muted">Aucune avance.</td></tr>
    @endforelse
    </tbody></table>
  </div><div class="card-footer bg-white">{{ $advances->links() }}</div></div>
</div>
@endsection

