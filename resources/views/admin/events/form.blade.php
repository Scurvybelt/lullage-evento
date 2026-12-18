@extends('layouts.admin')
@php
    $isNew = ! $event->exists;
@endphp
@section('title', $isNew ? 'Nuevo evento' : 'Editar evento')
@section('content')
<a href="{{ route('admin.events.index') }}" class="text-sm text-muted underline">← Eventos</a>
<h1 class="mt-2 text-3xl">{{ $isNew ? 'Nuevo evento' : 'Editar evento' }}</h1>

@if ($errors->any())
    <div role="alert" class="mt-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
        <p class="font-medium">Revisa los datos:</p>
        <ul class="ml-4 list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

@php
    $f = fn ($k, $d = null) => old($k, $event->{$k} ?? $d);
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $initialClasses = old('classes', $classes);
@endphp

<form method="POST" action="{{ $isNew ? route('admin.events.store') : route('admin.events.update', $event) }}" class="mt-6 grid gap-6 lg:grid-cols-3">
    @csrf
    @unless ($isNew) @method('PUT') @endunless

    <div class="space-y-6 lg:col-span-2">
        <section class="card space-y-4">
            <h2 class="text-xl">Datos generales</h2>
            <div><label class="label" for="name">Nombre del evento</label><input id="name" name="name" required class="input" value="{{ $f('name') }}"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="starts_at">Fecha y hora</label><input id="starts_at" type="datetime-local" name="starts_at" class="input" value="{{ old('starts_at', $dt($event->starts_at)) }}"></div>
                <div><label class="label" for="venue">Lugar</label><input id="venue" name="venue" class="input" value="{{ $f('venue') }}"></div>
                <div><label class="label" for="min_amount">Monto mínimo de compra (MXN)</label><input id="min_amount" name="min_amount" type="number" step="0.01" min="0" required class="input" value="{{ $f('min_amount') }}"></div>
                <div><label class="label" for="resubmit_deadline">Fecha límite para reenviar correcciones</label><input id="resubmit_deadline" type="datetime-local" name="resubmit_deadline" class="input" value="{{ old('resubmit_deadline', $dt($event->resubmit_deadline)) }}"><p class="hint">Después de esta fecha ya no se puede pedir ni enviar correcciones.</p></div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="size-4 accent-[#F0671A]" @checked(old('is_active', $event->is_active))> Registro abierto al público</label>
        </section>

        <section class="card space-y-4" x-data="classEditor(@js(array_values($initialClasses)))">
            <div class="flex items-center justify-between"><h2 class="text-xl">Clases y cupo</h2><button type="button" class="btn-ghost btn-sm" @click="add()">+ Agregar clase</button></div>
            <p class="hint">El cupo se descuenta con cada aprobación. Si lo aumentas, quien esté en lista de espera pasa automáticamente.</p>
            <template x-for="(row, i) in rows" :key="i">
                <div class="rounded-xl border border-line p-3">
                    <input type="hidden" :name="`classes[${i}][id]`" :value="row.id ?? ''">
                    <div class="grid gap-3 sm:grid-cols-6">
                        <div class="sm:col-span-3"><label class="label" :for="`cn${i}`">Nombre</label><input :id="`cn${i}`" :name="`classes[${i}][name]`" x-model="row.name" required class="input"></div>
                        <div class="sm:col-span-2"><label class="label" :for="`cs${i}`">Horario</label><input :id="`cs${i}`" :name="`classes[${i}][schedule]`" x-model="row.schedule" class="input"></div>
                        <div><label class="label" :for="`cc${i}`">Cupo</label><input :id="`cc${i}`" :name="`classes[${i}][capacity]`" x-model="row.capacity" type="number" min="0" required class="input"></div>
                        <div class="sm:col-span-6"><label class="label" :for="`cd${i}`">Descripción (opcional)</label><input :id="`cd${i}`" :name="`classes[${i}][description]`" x-model="row.description" class="input"></div>
                    </div>
                    <button type="button" class="mt-2 text-xs text-red-700 underline" x-show="rows.length > 1" @click="remove(i)">Quitar clase</button>
                </div>
            </template>
        </section>

        <section class="card space-y-4">
            <h2 class="text-xl">Instrucciones y show (van en el correo de aprobación)</h2>
            <p class="hint">Lo que dejes vacío aparecerá como «[por definir]» en el correo.</p>
            <div><label class="label" for="arrival_time">Horario de llegada</label><input id="arrival_time" name="arrival_time" class="input" value="{{ $f('arrival_time') }}"></div>
            <div><label class="label" for="how_to_enter">Cómo entrar</label><textarea id="how_to_enter" name="how_to_enter" rows="3" class="input">{{ $f('how_to_enter') }}</textarea></div>
            <div><label class="label" for="show_description">Cómo será el show</label><textarea id="show_description" name="show_description" rows="4" class="input">{{ $f('show_description') }}</textarea></div>
            <div><label class="label" for="program">Programa</label><textarea id="program" name="program" rows="4" class="input">{{ $f('program') }}</textarea></div>
            <div><label class="label" for="what_to_bring">Qué llevar</label><textarea id="what_to_bring" name="what_to_bring" rows="3" class="input">{{ $f('what_to_bring') }}</textarea></div>
            <div><label class="label" for="instructions">Instrucciones generales</label><textarea id="instructions" name="instructions" rows="3" class="input">{{ $f('instructions') }}</textarea></div>
        </section>

        <div class="flex gap-3"><button class="btn-primary">{{ $isNew ? 'Crear evento' : 'Guardar cambios' }}</button><a href="{{ route('admin.events.index') }}" class="btn-ghost">Cancelar</a></div>
    </div>

    @unless ($isNew)
    <aside class="space-y-6">
        <section class="card">
            <h2 class="text-xl">Liga y QR</h2>
            <p class="mt-2 break-all rounded-xl bg-sage px-3 py-2 text-xs">{{ $event->publicUrl() }}</p>
            <a href="{{ route('admin.events.qr', $event) }}" class="btn-primary btn-sm mt-3">Ver / descargar QR</a>
        </section>
    </aside>
    @endunless
</form>

@unless ($isNew)
<section class="card mt-6 max-w-2xl">
    <h2 class="text-xl">Folios válidos (cruce con ventas)</h2>
    <p class="mt-1 text-sm text-muted">Sube un CSV con columnas <code>folio,total,tienda</code> (total y tienda opcionales). Actualmente: <strong>{{ $event->validFolios()->count() }}</strong> folio(s). Si no hay folios cargados, este filtro se omite.</p>
    <form method="POST" action="{{ route('admin.events.folios', $event) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">
        @csrf
        <input type="file" name="csv" accept=".csv,.txt" required class="text-sm" aria-label="Archivo CSV de folios">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="replace" value="1" class="size-4 accent-[#F0671A]"> Reemplazar la lista actual</label>
        <button class="btn-ghost btn-sm">Importar</button>
    </form>
    @error('csv')<p class="error-text">{{ $message }}</p>@enderror
</section>
@endunless
@endsection
