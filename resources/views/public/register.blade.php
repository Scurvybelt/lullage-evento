@extends('layouts.public')
@section('title', 'Registro · '.$event->name)

@section('content')
<div class="mx-auto max-w-2xl">
    <p class="eyebrow">Registro de ticket</p>
    <h1 class="mt-2 text-3xl sm:text-4xl">{{ $event->name }}</h1>
    <p class="mt-3 text-muted">
        @if ($event->starts_at){{ ucfirst($event->starts_at->isoFormat('dddd D [de] MMMM [de] YYYY')) }}@endif
        @if ($event->venue) · {{ $event->venue }}@endif
    </p>
    <p class="mt-4 rounded-xl bg-sage px-4 py-3 text-sm">
        Para participar necesitas un ticket de compra de productos Lullage por
        <strong>más de ${{ number_format($event->min_amount, 2) }}</strong>. Te avisaremos por correo en cada paso.
    </p>

    @if ($errors->any())
        <div role="alert" class="mt-6 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
            Revisa los campos marcados: hay datos que corregir.
        </div>
    @endif

    <form method="POST" action="{{ route('register.store', $event->token) }}" enctype="multipart/form-data"
          x-data="ticketForm({ maxMb: {{ (int) (config('tickets.max_kb') / 1024) }} })" @submit="submit($event)" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}">
        <div class="hidden" aria-hidden="true"><label>No llenar este campo<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <fieldset class="card space-y-4">
            <legend class="font-display text-xl">Tus datos</legend>
            <div>
                <label for="name" class="label">Nombre completo</label>
                <input id="name" name="name" type="text" required maxlength="120" autocomplete="name" value="{{ old('name') }}" class="input @error('name') input-error @enderror" aria-describedby="name-err">
                @error('name')<p id="name-err" class="error-text">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="label">Correo electrónico</label>
                    <input id="email" name="email" type="email" required maxlength="160" autocomplete="email" inputmode="email" value="{{ old('email') }}" class="input @error('email') input-error @enderror">
                    @error('email')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label">Teléfono (10 dígitos)</label>
                    <input id="phone" name="phone" type="tel" required maxlength="20" autocomplete="tel" inputmode="tel" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror">
                    @error('phone')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            @if ($event->classes->count() > 1)
                <div>
                    <span class="label" id="class-label">¿A qué clase quieres entrar?</span>
                    <div class="space-y-2" role="radiogroup" aria-labelledby="class-label">
                        @foreach ($event->classes as $class)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-white p-3 has-[:checked]:border-brand has-[:checked]:bg-orange-50">
                                <input type="radio" name="event_class_id" value="{{ $class->id }}" required class="mt-1 size-4 accent-[#F0671A]" @checked(old('event_class_id') == $class->id)>
                                <span>
                                    <span class="block font-medium">{{ $class->name }}</span>
                                    @if ($class->schedule)<span class="block text-sm text-muted">{{ $class->schedule }}</span>@endif
                                    @if ($class->isFull())<span class="mt-1 inline-block text-xs text-sky-800">Cupo lleno: tu registro podría quedar en lista de espera.</span>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('event_class_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            @else
                <input type="hidden" name="event_class_id" value="{{ $event->classes->first()?->id }}">
                @if ($event->classes->first())<p class="text-sm text-muted">Clase: <strong class="text-ink">{{ $event->classes->first()->name }}</strong></p>@endif
            @endif
        </fieldset>

        <fieldset class="card space-y-4">
            <legend class="font-display text-xl">Tu ticket de compra</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="folio" class="label">Folio del ticket</label>
                    <input id="folio" name="folio" type="text" required maxlength="60" autocomplete="off" value="{{ old('folio') }}" class="input @error('folio') input-error @enderror">
                    @error('folio')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="total" class="label">Total del ticket (MXN)</label>
                    <input id="total" name="total" type="text" inputmode="decimal" required maxlength="14" placeholder="1,500.00" value="{{ old('total') }}" class="input @error('total') input-error @enderror">
                    @error('total')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store" class="label">Tienda o sucursal</label>
                    <input id="store" name="store" type="text" required maxlength="120" value="{{ old('store') }}" class="input @error('store') input-error @enderror">
                    @error('store')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="purchase_date" class="label">Fecha de compra</label>
                    <input id="purchase_date" name="purchase_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('purchase_date') }}" class="input @error('purchase_date') input-error @enderror">
                    @error('purchase_date')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="ticket" class="label">Foto del ticket</label>
                <input id="ticket" name="ticket" type="file" accept="image/jpeg,image/png,image/webp" required @change="pick($event)"
                       class="block w-full rounded-xl border border-dashed border-line bg-white p-3 text-sm file:mr-4 file:rounded-full file:border-0 file:bg-ink file:px-4 file:py-2 file:text-sm file:font-semibold file:text-paper">
                <p class="hint">JPG, PNG o WEBP, máximo {{ (int) (config('tickets.max_kb') / 1024) }} MB. Que se vea completo, derecho, con buena luz y sin reflejos.</p>
                <p x-show="fileError" x-text="fileError" x-cloak class="error-text" role="alert"></p>
                @error('ticket')<p class="error-text">{{ $message }}</p>@enderror
                <div x-show="preview" x-cloak class="mt-3">
                    <img :src="preview" alt="Vista previa del ticket" class="max-h-80 rounded-xl border border-line">
                </div>
            </div>
        </fieldset>

        <div class="card space-y-3">
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="consent" value="1" required class="mt-1 size-4 accent-[#F0671A]" @checked(old('consent'))>
                <span>He leído y acepto el <a href="{{ route('privacy') }}" target="_blank" class="underline">aviso de privacidad</a> y autorizo el tratamiento de mis datos para validar mi ticket y recibir información de este evento.</span>
            </label>
            @error('consent')<p class="error-text">{{ $message }}</p>@enderror

            @if (config('tickets.turnstile_site_key'))
                <div class="cf-turnstile" data-sitekey="{{ config('tickets.turnstile_site_key') }}"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif
            @error('captcha')<p class="error-text">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn-accent w-full sm:w-auto" :disabled="sending">
            <svg x-show="sending" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" class="opacity-75"/></svg>
            <span x-text="sending ? 'Enviando… no cierres la página' : 'Enviar mi registro'">Enviar mi registro</span>
        </button>
    </form>
</div>
@endsection
