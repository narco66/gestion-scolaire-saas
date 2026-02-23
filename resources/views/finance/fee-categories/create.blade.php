@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Nouvelle categorie de frais</h2>
        <a href="{{ route('fee-categories.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('fee-categories.store') }}">
                @csrf
                @include('finance.fee-categories._form')
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Enregistrer</button>
                    <a href="{{ route('fee-categories.index') }}" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

