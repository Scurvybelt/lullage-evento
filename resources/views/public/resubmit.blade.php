@extends('layouts.public')
@section('title', 'Corregir mi registro')

@section('content')
<div class="mx-auto max-w-2xl">
    <p class="eyebrow">{{ $registration->event->name }}</p>
    <h1 class="mt-2 text-3xl sm:text-4xl">Corrige tu registro</h1>
    <blockquote class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-amber-900"><span class="font-semibold">Lo que necesitamos:</span> {{ $registration->status_reason }}</blockquote>
    <p class="mt-3 text-sm text-muted">Te quedan {{ $registration->resubmitsLeft() }} reenvío(s). Si no subes una foto nueva usaremos la anterior.</p>

    @if ($errors->any())
        <div role="alert" class="mt-6 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">Revisa los campos marcados.</div>
    @endif

    @php($s = $registration->submission)
    <form method="POST" action="{{ route('resubmit.store', $token) }}" enctype="multipart/form-data" x-data="ticketForm({ maxMb: {{ (int) (config('tickets.max_kb') / 1024) }} })" @submit="submit($event)" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}">
        <div class="hidden" aria-hidden="true"><label>No llenar<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <fieldset class="card space-y-4">
            <legend class="font-display text-xl">Datos del ticket</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="folio" class="label">Folio del ticket</label>
                    <input id="folio" name="folio" required maxlength="60" value="{{ old('folio', $s?->folio) }}" class="input @error('folio') input-error @enderror">
                    @error('folio')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="total" class="label">Total del ticket (MXN)</label>
                    <input id="total" name="total" inputmode="decimal" required maxlength="14" value="{{ old('total', $s ? number_format($s->total, 2, '.', '') : '') }}" class="input @error('total') input-error @enderror">
                    @error('total')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store" class="label">Tienda o sucursal</label>
                    <input id="store" name="store" required maxlength="120" value="{{ old('store', $s?->store) }}" class="input @error('store') input-error @enderror">
                    @error('store')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="purchase_date" class="label">Fecha de compra</label>
                    <input id="purchase_date" name="purchase_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('purchase_date', $s?->purchase_date?->toDateString()) }}" class="input @error('purchase_date') input-error @enderror">
                    @error('purchase_date')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="ticket" class="label">Nueva foto del ticket (opcional)</label>
                <input id="ticket" name="ticket" type="file" accept="image/jpeg,image/png,image/webp" @change="pick($event)"
                       class="block w-full rounded-xl border border-dashed border-line bg-white p-3 text-sm file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper">
                <p x-show="fileError" x-text="fileError" x-cloak class="error-text" role="alert"></p>
                @error('ticket')<p class="error-text">{{ $message }}</p>@enderror
                <div x-show="preview" x-cloak class="mt-3"><img :src="preview" alt="Vista previa del ticket" class="max-h-80 rounded-xl border border-line"></div>
            </div>
        </fieldset>
        <button type="submit" class="btn-accent" :disabled="sending"><span x-text="sending ? 'Enviando…' : 'Reenviar mi registro'">Reenviar mi registro</span></button>
    </form>
</div>
@endsection
