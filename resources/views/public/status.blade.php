@extends('layouts.public')
@section('title', 'Estado de tu registro')
@php
    use App\Enums\RegistrationStatus as S;
    $status = $registration->status;
@endphp
@section('content')
<div class="mx-auto max-w-2xl">
    <p class="eyebrow">{{ $registration->event->name }}</p>
    <h1 class="mt-2 text-3xl sm:text-4xl">Estado de tu registro</h1>

    <div class="card mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-muted">Registro de</p>
                <p class="font-medium">{{ $registration->name }}</p>
            </div>
            <span class="badge {{ $status->badge() }} text-sm">{{ $status->label() }}</span>
        </div>

        <div class="mt-5 border-t border-line pt-5 text-sm">
            @switch($status)
                @case(S::Enviado)
                @case(S::EnRevision)
                    <p class="text-base">Estamos revisando tu ticket. Te avisaremos por correo en cuanto tengamos una respuesta.</p>
                    @break
                @case(S::Aprobado)
                    <p class="text-base font-medium">¡Tu lugar está confirmado! Estas son las instrucciones del evento:</p>
                    <div class="mt-5">@include('partials.event-details', ['event' => $registration->event, 'class' => $registration->eventClass])</div>
                    @break
                @case(S::FaltaInformacion)
                    <p class="text-base">Necesitamos que corrijas algo de tu registro:</p>
                    <blockquote class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-amber-900">{{ $registration->status_reason }}</blockquote>
                    @if ($registration->canResubmit())
                        <p class="mt-4 text-muted">Puedes reenviar tu registro hasta el {{ ($registration->resubmit_expires_at ?? $registration->event->resubmit_deadline)?->isoFormat('D [de] MMMM, h:mm a') }}. Te quedan {{ $registration->resubmitsLeft() }} reenvío(s).</p>
                        <a href="{{ $registration->resubmitUrl() }}" class="btn-accent mt-4">Corregir y reenviar</a>
                    @else
                        <p class="mt-4 text-muted">El plazo para reenviar ya terminó.</p>
                    @endif
                    @break
                @case(S::ListaDeEspera)
                    <p class="text-base">Tu ticket es válido, pero el cupo de tu clase está lleno. Estás en la <strong>lista de espera</strong>.</p>
                    @if ($position)<p class="mt-2 text-muted">Tu lugar en la lista: <strong class="text-ink">{{ $position }}</strong>. Si se libera un lugar te aprobaremos automáticamente y te avisaremos por correo.</p>@endif
                    @break
                @case(S::Rechazado)
                    <p class="text-base">Lamentablemente no pudimos aceptar tu registro.</p>
                    @if ($registration->status_reason)<blockquote class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-red-900">{{ $registration->status_reason }}</blockquote>@endif
                    @break
                @case(S::Cancelado)
                    <p class="text-base">Tu lugar fue cancelado.</p>
                    @if ($registration->status_reason)<blockquote class="mt-3 rounded-xl bg-stone-100 px-4 py-3">{{ $registration->status_reason }}</blockquote>@endif
                    @break
            @endswitch
        </div>
    </div>
</div>
@endsection
