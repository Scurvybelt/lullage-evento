@extends('layouts.public')
@section('title', 'Lullage · Eventos y clases')

@section('content')
    <section class="grid items-center gap-10 py-6 md:grid-cols-2 md:py-14">
        <div>
            <p class="eyebrow">Cosmética anti-manchas · 130 años de belleza contigo</p>
            <h1 class="mt-3 text-4xl leading-tight sm:text-5xl">Vive la clase Lullage y despídete de las manchas</h1>
            <p class="mt-5 max-w-prose text-lg text-muted">
                Nuestras clases y eventos son para quienes ya confían en Lullage. Para reservar tu lugar,
                compra productos Lullage por más del monto mínimo del evento, registra tu ticket y
                <strong class="font-semibold text-ink">te avisamos por correo</strong> cuando lo revisemos.
            </p>

            @if ($events->count() === 1)
                <a href="{{ $events->first()->publicUrl() }}" class="btn-accent mt-8">Registrar mi ticket</a>
            @elseif ($events->isEmpty())
                <p class="mt-8 rounded-xl border border-line bg-card px-4 py-3 text-sm text-muted">Pronto anunciaremos el próximo evento. ¡Vuelve a visitarnos!</p>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3" aria-hidden="true">
            <img src="{{ asset('images/marca/splendor.jpg') }}" alt="" class="aspect-[4/5] w-full rounded-2xl object-cover">
            <img src="{{ asset('images/marca/solar.jpg') }}" alt="" class="mt-8 aspect-[4/5] w-full rounded-2xl object-cover">
            <img src="{{ asset('images/marca/bella.jpg') }}" alt="" class="-mt-8 aspect-[4/5] w-full rounded-2xl object-cover">
            <img src="{{ asset('images/marca/serums.jpg') }}" alt="" class="aspect-[4/5] w-full rounded-2xl object-cover">
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-3" aria-label="Cómo funciona">
        @foreach ([
            ['1', 'Compra', 'Adquiere productos Lullage por más del monto mínimo del evento y conserva tu ticket.'],
            ['2', 'Regístrate', 'Captura tus datos y sube una foto clara de tu ticket. Te confirmamos de inmediato por correo.'],
            ['3', 'Recibe tu respuesta', 'Revisamos tu ticket y te escribimos con las instrucciones del evento y cómo será el show.'],
        ] as [$n, $title, $text])
            <div class="card">
                <span class="font-display text-3xl text-brand-deep">{{ $n }}</span>
                <h2 class="mt-2 text-xl">{{ $title }}</h2>
                <p class="mt-2 text-sm text-muted">{{ $text }}</p>
            </div>
        @endforeach
    </section>

    @if ($events->count() > 1)
        <section class="mt-12">
            <h2 class="text-2xl">Eventos disponibles</h2>
            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($events as $event)
                    <li class="card flex items-center justify-between gap-4">
                        <div>
                            <p class="font-medium">{{ $event->name }}</p>
                            @if ($event->starts_at)<p class="text-sm text-muted">{{ $event->starts_at->isoFormat('D [de] MMMM [de] YYYY') }}</p>@endif
                        </div>
                        <a href="{{ $event->publicUrl() }}" class="btn-accent btn-sm shrink-0">Registrarme</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
