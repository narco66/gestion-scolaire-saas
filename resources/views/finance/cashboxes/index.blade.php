@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Caisses</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('cash-movements.index') }}" class="btn btn-outline-secondary">Mouvements</a>
      <a href="{{ route('cashboxes.create') }}" class="btn btn-primary">Nouvelle caisse</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="table-light"><tr><th>Code</th><th>Nom</th><th>Solde</th><th>Defaut</th><th>Active</th><th>Actions</th></tr></thead>
      <tbody>
      @forelse($cashboxes as $cashbox)
        <tr>
          <td>{{ $cashbox->code }}</td><td>{{ $cashbox->name }}</td>
          <td>{{ number_format((float)$cashbox->current_balance,0,',',' ') }} {{ $cashbox->currency }}</td>
          <td>{{ $cashbox->is_default ? 'Oui' : 'Non' }}</td>
          <td>{{ $cashbox->is_active ? 'Oui' : 'Non' }}</td>
          <td><a href="{{ route('cashboxes.edit', $cashbox) }}" class="btn btn-sm btn-outline-warning">Modifier</a></td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted">Aucune caisse.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div><div class="card-footer bg-white">{{ $cashboxes->links() }}</div></div>
</div>
@endsection

