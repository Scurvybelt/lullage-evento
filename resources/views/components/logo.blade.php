@props(['class' => 'h-8'])
{{-- Logotipo: si existe public/images/logo.svg|png se usa; si no, se dibuja la versión en recuadro de la marca. --}}
@php
    $file = collect(['logo.svg', 'logo.png'])->first(fn ($f) => file_exists(public_path('images/'.$f)));
@endphp
@if ($file)
    <img src="{{ asset('images/'.$file) }}" alt="Lullage" class="{{ $class }} w-auto">
@else
    <span class="inline-flex flex-col items-center border border-ink bg-white px-4 py-1.5 leading-none text-ink" role="img" aria-label="Lullage, even skin experts">
        <span class="font-display text-xl tracking-[0.14em]">LULLAGE</span>
        <span class="mt-0.5 text-[8px] tracking-[0.22em]">even skin experts</span>
    </span>
@endif
