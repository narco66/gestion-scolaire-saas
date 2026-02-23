@extends('layouts.app')
@section('content')
<div class="container-fluid"><h2 class="fw-bold mb-4">Modifier categorie de charge</h2><div class="card border-0 shadow-sm"><div class="card-body"><form method="POST" action="{{ route('expense-categories.update', $expenseCategory) }}">@csrf @method('PUT') @include('finance.expense-categories._form', ['expenseCategory' => $expenseCategory])<div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Mettre a jour</button><a href="{{ route('expense-categories.index') }}" class="btn btn-outline-secondary">Retour</a></div></form></div></div></div>
@endsection

