@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier programme</h2>
        <a href="{{ route('programmes.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>

    <form method="POST" action="{{ route('programmes.update', $programme) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        @include('programmes.partials.form', ['programme' => $programme])
        <div class="mt-3">
            <button class="btn btn-primary" type="submit">Mettre a jour</button>
        </div>
    </form>
</div>
@endsection

