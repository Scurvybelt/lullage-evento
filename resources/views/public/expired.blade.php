@extends('layouts.public')
@section('title', $title ?? 'Liga no disponible')
@section('content')
<div class="mx-auto max-w-xl text-center">
    <h1 class="text-3xl">{{ $title ?? 'Esta liga ya no está disponible' }}</h1>
    <p class="mt-4 text-muted">{{ $message ?? 'La liga venció o ya no es válida. Si necesitas ayuda, responde al correo que te enviamos.' }}</p>
    <a href="{{ route('home') }}" class="btn-ghost mt-8">Volver al inicio</a>
</div>
@endsection
