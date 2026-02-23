@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-3">Nouvelle preinscription</h2>
    <form method="POST" action="{{ route('pre-enrollments.store') }}" class="card border-0 shadow-sm p-4">
        @csrf
        @include('pre-enrollments.partials.form', ['item' => null])
    </form>
</div>
@endsection
