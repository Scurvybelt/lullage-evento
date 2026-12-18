@extends('layouts.public')
@section('title', 'Recibimos tu ticket')
@section('content')
<div class="mx-auto max-w-xl text-center">
    <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-sage text-2xl" aria-hidden="true">✓</div>
    <h1 class="mt-5 text-3xl sm:text-4xl">Recibimos tu ticket</h1>
    <p class="mt-4 text-muted">
        Gracias, {{ explode(' ', trim($registration->name))[0] }}. Tu registro para <strong class="text-ink">{{ $registration->event->name }}</strong> está en revisión.
        Te enviamos un correo de confirmación a <strong class="text-ink">{{ $registration->email }}</strong>; te avisaremos por ahí en cada cambio.
    </p>
    <p class="mt-3 text-sm text-muted">Si no lo ves en unos minutos, revisa tu carpeta de spam o correo no deseado.</p>
    <a href="{{ $registration->statusUrl() }}" class="btn-primary mt-8">Ver el estado de mi registro</a>
</div>
@endsection
