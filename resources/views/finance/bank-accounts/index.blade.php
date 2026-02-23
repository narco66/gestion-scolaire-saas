@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Comptes banque/mobile</h2>
    <a href="{{ route('bank-accounts.create') }}" class="btn btn-primary">Nouveau compte</a>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead class="table-light"><tr><th>Code</th><th>Banque</th><th>Compte</th><th>Numero</th><th>Solde</th><th>Defaut</th><th>Actions</th></tr></thead>
      <tbody>
      @forelse($bankAccounts as $bankAccount)
        <tr>
          <td>{{ $bankAccount->code }}</td><td>{{ $bankAccount->bank_name }}</td><td>{{ $bankAccount->account_name }}</td><td>{{ $bankAccount->account_number }}</td>
          <td>{{ number_format((float)$bankAccount->current_balance,0,',',' ') }} {{ $bankAccount->currency }}</td>
          <td>{{ $bankAccount->is_default ? 'Oui' : 'Non' }}</td>
          <td><a href="{{ route('bank-accounts.edit', $bankAccount) }}" class="btn btn-sm btn-outline-warning">Modifier</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted">Aucun compte.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div><div class="card-footer bg-white">{{ $bankAccounts->links() }}</div></div>
</div>
@endsection

