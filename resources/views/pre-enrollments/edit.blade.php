@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h2 class="fw-bold mb-3">Modifier preinscription</h2>
    <form method="POST" action="{{ route('pre-enrollments.update', $preEnrollment) }}" class="card border-0 shadow-sm p-4">
        @csrf
        @method('PUT')
        @include('pre-enrollments.partials.form', ['item' => $preEnrollment])
    </form>
</div>
@endsection
