@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Modifier tarif versionne</h2>
        <a href="{{ route('fee-schedules.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('fee-schedules.update', $feeSchedule) }}">
                @csrf
                @method('PUT')
                @include('finance.fee-schedules._form', ['feeSchedule' => $feeSchedule])
                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Mettre a jour</button>
                    <a href="{{ route('fee-schedules.show', $feeSchedule) }}" class="btn btn-outline-info">Voir</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

