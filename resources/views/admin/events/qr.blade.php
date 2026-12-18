@extends('layouts.admin')
@section('title', 'QR · '.$event->name)
@section('content')
<a href="{{ route('admin.events.index') }}" class="text-sm text-muted underline print:hidden">← Eventos</a>
<div class="mx-auto mt-4 max-w-md text-center">
    <p class="eyebrow">Liga y QR del evento</p>
    <h1 class="mt-1 text-3xl">{{ $event->name }}</h1>
    <div class="card mt-6">
        <div class="mx-auto w-72 max-w-full [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="Código QR del registro del evento">{!! $svg !!}</div>
        <p class="mt-4 break-all rounded-xl bg-sage px-3 py-2 text-sm" data-testid="event-url">{{ $event->publicUrl() }}</p>
        <div class="mt-4 flex flex-wrap justify-center gap-2 print:hidden" x-data="copyButton(@js($event->publicUrl()))">
            <button type="button" class="btn-ghost btn-sm" @click="copy()"><span x-text="done ? '¡Copiada!' : 'Copiar liga'">Copiar liga</span></button>
            <a href="{{ route('admin.events.qr', [$event, 'descargar' => 1]) }}" class="btn-primary btn-sm">Descargar QR (SVG)</a>
            <button type="button" class="btn-ghost btn-sm" onclick="window.print()">Imprimir</button>
        </div>
    </div>
    @if (! $event->is_active)<p class="mt-4 text-sm text-amber-800">Este evento está cerrado: la liga mostrará que el registro no está disponible.</p>@endif
</div>
@endsection
