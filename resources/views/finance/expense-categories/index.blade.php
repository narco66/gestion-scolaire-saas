@extends('layouts.app')
@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Categories de charges</h2>
    <div class="d-flex gap-2">
      <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Depenses</a>
      <a href="{{ route('expense-categories.create') }}" class="btn btn-primary">Nouvelle categorie</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table table-hover mb-0"><thead class="table-light"><tr><th>Code</th><th>Nom</th><th>Actif</th><th>Actions</th></tr></thead><tbody>
    @forelse($expenseCategories as $expenseCategory)
      <tr><td>{{ $expenseCategory->code }}</td><td>{{ $expenseCategory->name }}</td><td>{{ $expenseCategory->is_active ? 'Oui' : 'Non' }}</td><td><a class="btn btn-sm btn-outline-warning" href="{{ route('expense-categories.edit', $expenseCategory) }}">Modifier</a></td></tr>
    @empty
      <tr><td colspan="4" class="text-center text-muted">Aucune categorie.</td></tr>
    @endforelse
    </tbody></table>
  </div><div class="card-footer bg-white">{{ $expenseCategories->links() }}</div></div>
</div>
@endsection

