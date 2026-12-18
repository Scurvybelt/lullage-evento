@extends('layouts.admin')
@section('title', 'Eventos · Administración')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><p class="eyebrow">Configuración</p><h1 class="text-3xl">Eventos</h1></div>
    <a href="{{ route('admin.events.create') }}" class="btn-accent btn-sm">Nuevo evento</a>
</div>
<div class="mt-5 grid gap-4 md:grid-cols-2">
    @forelse ($events as $event)
        <article class="card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl">{{ $event->name }}</h2>
                    <p class="text-sm text-muted">{{ $event->starts_at?->isoFormat('D MMM YYYY, h:mm a') ?? 'Sin fecha' }}</p>
                </div>
                <span class="badge {{ $event->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-stone-200 text-stone-700' }}">{{ $event->is_active ? 'Abierto' : 'Cerrado' }}</span>
            </div>
            <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                <div><dt class="text-muted">Mínimo</dt><dd class="font-medium">${{ number_format($event->min_amount, 0) }}</dd></div>
                <div><dt class="text-muted">Registros</dt><dd class="font-medium">{{ $event->registrations_count }}</dd></div>
                <div><dt class="text-muted">Cupo total</dt><dd class="font-medium">{{ $event->classes->sum('capacity') }}</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.events.edit', $event) }}" class="btn-primary btn-sm">Editar</a>
                <a href="{{ route('admin.events.qr', $event) }}" class="btn-ghost btn-sm">QR y liga</a>
                <a href="{{ route('admin.registrations.index', ['event' => $event->id]) }}" class="btn-ghost btn-sm">Ver registros</a>
            </div>
        </article>
    @empty
        <p class="text-muted">Aún no hay eventos.</p>
    @endforelse
</div>
@endsection
