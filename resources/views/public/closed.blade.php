@extends('layouts.public')
@section('title', 'Registro cerrado')
@section('content')
<div class="mx-auto max-w-xl text-center">
    <p class="eyebrow">{{ $event->name }}</p>
    <h1 class="mt-3 text-3xl">El registro no está disponible</h1>
    <p class="mt-4 text-muted">Este evento ya no recibe registros por ahora. Gracias por tu interés en Lullage.</p>
    <a href="{{ route('home') }}" class="btn-ghost mt-8">Volver al inicio</a>
</div>
@endsection
