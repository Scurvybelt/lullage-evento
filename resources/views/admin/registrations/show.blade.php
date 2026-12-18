@extends('layouts.admin')
@section('title', $registration->name.' · Registro')
@php
    use App\Enums\RegistrationStatus as S;
    use App\Enums\CheckStatus;
    $full = $approved >= $class->capacity;
    $status = $registration->status;
    $canApprove = in_array($status, [S::EnRevision, S::ListaDeEspera]) && ! $full;
@endphp

@section('content')
<a href="{{ route('admin.registrations.index') }}" class="text-sm text-muted underline">← Volver a registros</a>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="eyebrow">{{ $registration->event->name }}</p>
        <h1 class="text-3xl">{{ $registration->name }}</h1>
    </div>
    <span class="badge {{ $status->badge() }} text-sm" data-testid="status">{{ $status->label() }}</span>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    {{-- Columna izquierda: ticket y datos --}}
    <div class="space-y-6 lg:col-span-3">
        <section class="card" x-data="zoomViewer()" aria-labelledby="h-ticket">
            <div class="flex items-center justify-between gap-2">
                <h2 id="h-ticket" class="text-xl">Foto del ticket</h2>
                @if ($submission)
                <div class="flex items-center gap-1" role="group" aria-label="Zoom">
                    <button type="button" class="btn-ghost btn-sm" @click="step(-0.25)" aria-label="Alejar">−</button>
                    <span class="w-12 text-center text-xs" x-text="Math.round(zoom*100)+'%'">100%</span>
                    <button type="button" class="btn-ghost btn-sm" @click="step(0.25)" aria-label="Acercar">+</button>
                    <button type="button" class="btn-ghost btn-sm" @click="zoom = 1">100%</button>
                    <button type="button" class="btn-ghost btn-sm" @click="open = true">Pantalla completa</button>
                </div>
                @endif
            </div>
            @if ($submission)
                <div class="mt-3 max-h-[70vh] overflow-auto rounded-xl border border-line bg-stone-100">
                    <img src="{{ route('admin.registrations.ticket', $registration) }}?v={{ $submission->id }}" alt="Foto del ticket de {{ $registration->name }}"
                         class="mx-auto block h-auto max-w-none origin-top-left" :style="`width: ${zoom * 100}%`">
                </div>
                <div x-show="open" x-cloak class="fixed inset-0 z-50 flex flex-col bg-black/90" @keydown.escape.window="open = false" role="dialog" aria-modal="true" aria-label="Ticket en pantalla completa">
                    <div class="flex items-center justify-end gap-2 p-3">
                        <button type="button" class="btn-ghost btn-sm" @click="step(-0.25)">−</button>
                        <button type="button" class="btn-ghost btn-sm" @click="step(0.25)">+</button>
                        <button type="button" class="btn-accent btn-sm" @click="open = false">Cerrar</button>
                    </div>
                    <div class="flex-1 overflow-auto p-3"><img src="{{ route('admin.registrations.ticket', $registration) }}?v={{ $submission->id }}" alt="Ticket ampliado" class="mx-auto h-auto max-w-none" :style="`width: ${zoom * 60}%`"></div>
                </div>
            @else
                <p class="mt-3 text-sm text-muted">Este registro aún no tiene foto.</p>
            @endif
        </section>

        <section class="card" aria-labelledby="h-datos">
            <h2 id="h-datos" class="text-xl">Datos capturados</h2>
            <dl class="mt-3 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Correo</dt><dd>{{ $registration->email }}</dd></div>
                <div><dt class="text-muted">Teléfono</dt><dd>{{ $registration->phone }}</dd></div>
                <div><dt class="text-muted">Clase</dt><dd>{{ $class->name }} <span class="text-muted">({{ $approved }}/{{ $class->capacity }} aprobados)</span></dd></div>
                <div><dt class="text-muted">Consentimiento de privacidad</dt><dd>{{ $registration->consent_at?->isoFormat('D MMM YYYY, HH:mm') ?? '—' }}</dd></div>
                @if ($submission)
                    <div><dt class="text-muted">Folio</dt><dd class="font-mono">{{ $submission->folio }}</dd></div>
                    <div><dt class="text-muted">Total</dt><dd class="font-medium">${{ number_format($submission->total, 2) }} <span class="text-muted">(mínimo ${{ number_format($registration->event->min_amount, 2) }})</span></dd></div>
                    <div><dt class="text-muted">Tienda</dt><dd>{{ $submission->store }}</dd></div>
                    <div><dt class="text-muted">Fecha de compra</dt><dd>{{ $submission->purchase_date->isoFormat('D MMM YYYY') }}</dd></div>
                @endif
                <div><dt class="text-muted">Reenvíos usados</dt><dd>{{ $registration->resubmit_count }} de {{ config('tickets.max_resubmits') }}</dd></div>
                <div><dt class="text-muted">Registrado</dt><dd>{{ $registration->created_at->isoFormat('D MMM YYYY, HH:mm') }}</dd></div>
            </dl>
            @if ($registration->status_reason)<p class="mt-4 rounded-xl bg-sage px-4 py-3 text-sm"><strong>Motivo actual:</strong> {{ $registration->status_reason }}</p>@endif
        </section>

        <section class="card" aria-labelledby="h-hist">
            <h2 id="h-hist" class="text-xl">Historial</h2>
            <ol class="mt-3 space-y-3 border-l-2 border-line pl-4 text-sm">
                @foreach ($registration->histories->reverse() as $h)
                    <li>
                        <p class="font-medium">{{ $h->to_status->label() }} <span class="text-xs font-normal text-muted">· {{ str_replace('_', ' ', $h->action) }}</span></p>
                        <p class="text-xs text-muted">{{ $h->actor }} · {{ $h->created_at->isoFormat('D MMM YYYY, HH:mm') }}</p>
                        @if ($h->reason)<p class="mt-1 text-muted">«{{ $h->reason }}»</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    {{-- Columna derecha: filtros y acciones --}}
    <div class="space-y-6 lg:col-span-2">
        <section class="card" aria-labelledby="h-filtros">
            <div class="flex items-center justify-between">
                <h2 id="h-filtros" class="text-xl">Verificación automática</h2>
                @if ($submission)
                <form method="POST" action="{{ route('admin.registrations.reverify', $registration) }}">@csrf<button class="btn-ghost btn-sm">Volver a correr</button></form>
                @endif
            </div>
            <p class="mt-1 text-xs text-muted">Los filtros solo informan. La decisión es tuya.</p>
            <ul class="mt-4 space-y-3">
                @forelse ($submission?->checks ?? [] as $c)
                    @php($cs = CheckStatus::from($c['status']))
                    <li class="rounded-xl border border-line p-3" data-check="{{ $c['key'] }}" data-status="{{ $c['status'] }}">
                        <div class="flex items-center justify-between gap-2"><span class="text-sm font-medium">{{ $c['label'] }}</span><span class="badge {{ $cs->badge() }}">{{ $cs->label() }}</span></div>
                        <p class="mt-1 text-xs text-muted">{{ $c['detail'] }}</p>
                        @if (! empty($c['related_registration_id']) && isset($related[$c['related_registration_id']]))
                            @php($rel = $related[$c['related_registration_id']])
                            <a href="{{ route('admin.registrations.show', $rel) }}" class="mt-1 inline-block text-xs font-medium text-brand-deep underline">Ver registro original: {{ $rel->name }} ({{ $rel->status->label() }})</a>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-muted">Sin resultados todavía.</li>
                @endforelse
            </ul>
        </section>

        <section class="card" aria-labelledby="h-acc" x-data="{ reason: @js(old('reason', '')) }">
            <h2 id="h-acc" class="text-xl">Decisión</h2>
            @if ($full && in_array($status, [S::EnRevision, S::ListaDeEspera]))
                <p class="mt-2 rounded-xl bg-sky-50 px-3 py-2 text-sm text-sky-900">La clase está llena ({{ $approved }}/{{ $class->capacity }}). Solo puedes mandar a lista de espera o rechazar.</p>
            @endif

            @if (in_array($status, [S::EnRevision, S::ListaDeEspera, S::FaltaInformacion, S::Aprobado]))
                <div class="mt-3">
                    <label for="reason" class="label">Motivo / mensaje para la persona</label>
                    <textarea id="reason" x-model="reason" rows="3" maxlength="1000" class="input" placeholder="Obligatorio para corrección, rechazo y cancelación"></textarea>
                </div>
                <form id="act" method="POST" class="mt-4 flex flex-wrap gap-2">
                    @csrf
                    <input type="hidden" name="reason" :value="reason">
                    @if ($canApprove)
                        <button class="btn-primary" formaction="{{ route('admin.registrations.act', [$registration, 'aprobar']) }}">Aprobar</button>
                    @endif
                    @if ($status === S::EnRevision)
                        <button class="btn-ghost" :disabled="!reason.trim()" formaction="{{ route('admin.registrations.act', [$registration, 'corregir']) }}">Pedir corrección</button>
                        @if ($full)<button class="btn-ghost" formaction="{{ route('admin.registrations.act', [$registration, 'espera']) }}">Lista de espera</button>@endif
                    @endif
                    @if (in_array($status, [S::EnRevision, S::ListaDeEspera, S::FaltaInformacion]))
                        <button class="btn-danger" :disabled="!reason.trim()" formaction="{{ route('admin.registrations.act', [$registration, 'rechazar']) }}">Rechazar</button>
                    @endif
                    @if ($status === S::Aprobado)
                        <button class="btn-danger" :disabled="!reason.trim()" formaction="{{ route('admin.registrations.act', [$registration, 'cancelar']) }}">Cancelar lugar</button>
                    @endif
                </form>
                <p class="hint">Cada acción envía un correo a la persona. «Pedir corrección» envía una liga única de reenvío ({{ $registration->resubmitsLeft() }} reenvío(s) restante(s)).</p>
            @else
                <p class="mt-2 text-sm text-muted">Este registro está en estado final: no hay acciones disponibles.</p>
            @endif
        </section>

        <p class="text-xs text-muted">Liga de estado de la persona: <a class="underline" href="{{ $registration->statusUrl() }}" target="_blank" rel="noopener">abrir</a></p>
    </div>
</div>
@endsection
