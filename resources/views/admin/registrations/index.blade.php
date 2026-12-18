@extends('layouts.admin')
@section('title', 'Registros · Administración')

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><p class="eyebrow">Revisión</p><h1 class="text-3xl">Registros</h1></div>
    <a href="{{ route('admin.registrations.export', request()->only('event')) }}" class="btn-ghost btn-sm">Exportar aprobados (CSV)</a>
</div>

<form method="GET" class="card mt-5 grid gap-3 sm:grid-cols-4" role="search">
    <div>
        <label for="q" class="label">Buscar</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Nombre o correo" class="input">
    </div>
    <div>
        <label for="event" class="label">Evento</label>
        <select id="event" name="event" class="input"><option value="">Todos</option>
            @foreach ($events as $e)<option value="{{ $e->id }}" @selected(request('event') == $e->id)>{{ $e->name }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="status" class="label">Estado</label>
        <select id="status" name="status" class="input"><option value="">Todos</option>
            @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
    </div>
    <div class="flex items-end gap-2"><button class="btn-primary">Filtrar</button><a href="{{ route('admin.registrations.index') }}" class="btn-ghost">Limpiar</a></div>
</form>

<div class="mt-5 overflow-hidden rounded-2xl border border-line bg-card">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-sage/60 text-xs uppercase tracking-wide text-muted">
                <tr><th class="px-4 py-3">Persona</th><th class="px-4 py-3">Evento / clase</th><th class="px-4 py-3">Ticket</th><th class="px-4 py-3">Filtros</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Fecha</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
            @forelse ($registrations as $r)
                @php($s = $r->submission)
                <tr class="hover:bg-paper">
                    <td class="px-4 py-3"><a href="{{ route('admin.registrations.show', $r) }}" class="font-medium underline-offset-2 hover:underline">{{ $r->name }}</a><div class="text-xs text-muted">{{ $r->email }}</div></td>
                    <td class="px-4 py-3">{{ $r->event->name }}<div class="text-xs text-muted">{{ $r->eventClass->name }}</div></td>
                    <td class="px-4 py-3">@if ($s)<span class="font-mono text-xs">{{ $s->folio }}</span><div class="text-xs text-muted">${{ number_format($s->total, 2) }}</div>@else<span class="text-muted">—</span>@endif</td>
                    <td class="px-4 py-3">
                        @if ($s && $s->worstCheck())
                            @php($w = \App\Enums\CheckStatus::from($s->worstCheck()))
                            <span class="badge {{ $w->badge() }}">{{ $w->label() }}</span>
                        @else<span class="text-muted">—</span>@endif
                    </td>
                    <td class="px-4 py-3"><span class="badge {{ $r->status->badge() }}">{{ $r->status->label() }}</span></td>
                    <td class="whitespace-nowrap px-4 py-3 text-xs text-muted">{{ $r->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-muted">No hay registros con estos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $registrations->links() }}</div>
@endsection
