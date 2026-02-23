@extends('layouts.app')
@section('content')
<div class="container-fluid">
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Depense {{ $expense->number }}</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Retour</a>
      @if($expense->status !== 'annule')
      <form method="POST" action="{{ route('expenses.cancel', $expense) }}" class="d-flex gap-2">
        @csrf
        <input type="text" name="cancellation_reason" class="form-control form-control-sm" placeholder="Motif d'annulation" required>
        <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Confirmer l\\'annulation de cette depense ?')">Annuler</button>
      </form>
      @endif
    </div>
  </div>
  <div class="row g-4">
    <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-body"><ul class="list-group list-group-flush">
      <li class="list-group-item"><b>Date:</b> {{ optional($expense->expense_date)->format('d/m/Y') }}</li>
      <li class="list-group-item"><b>Categorie:</b> {{ $expense->category?->name ?? '-' }}</li>
      <li class="list-group-item"><b>Montant:</b> {{ number_format((float)$expense->amount,0,',',' ') }} {{ $expense->currency }}</li>
      <li class="list-group-item"><b>Statut:</b> {{ $expense->status }}</li>
      <li class="list-group-item"><b>Beneficiaire:</b> {{ $expense->vendor_name ?? '-' }}</li>
      <li class="list-group-item"><b>Mode:</b> {{ $expense->payment_mode ?? '-' }}</li>
      <li class="list-group-item"><b>Reference:</b> {{ $expense->reference ?? '-' }}</li>
      <li class="list-group-item"><b>Support:</b> {{ $expense->cashbox?->name ?? ($expense->bankAccount?->bank_name.' - '.$expense->bankAccount?->account_name) }}</li>
      <li class="list-group-item"><b>Description:</b> {{ $expense->description ?? '-' }}</li>
      @if($expense->cancelled_at)
      <li class="list-group-item"><b>Annule le:</b> {{ optional($expense->cancelled_at)->format('d/m/Y H:i') }}</li>
      <li class="list-group-item"><b>Motif:</b> {{ $expense->cancellation_reason }}</li>
      @endif
    </ul></div></div></div>
    <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Mouvements de tresorerie lies</strong></div><div class="table-responsive">
      <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Date</th><th>Type</th><th>Montant</th><th>Description</th></tr></thead><tbody>
      @forelse($movements as $m)
        <tr><td>{{ optional($m->movement_date)->format('d/m/Y') }}</td><td>{{ $m->movement_type }}</td><td>{{ number_format((float)$m->amount,0,',',' ') }} {{ $m->currency }}</td><td>{{ $m->description }}</td></tr>
      @empty
        <tr><td colspan="4" class="text-center text-muted">Aucun mouvement.</td></tr>
      @endforelse
      </tbody></table>
    </div></div></div>
  </div>
</div>
@endsection

