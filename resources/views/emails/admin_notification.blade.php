@component('mail::message')
Bonjour {{ $user->name }},

{!! nl2br(e($bodyMessage)) !!}

Cordialement,  
L’administration

@endcomponent
