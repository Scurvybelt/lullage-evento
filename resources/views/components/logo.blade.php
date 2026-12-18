@props(['class' => 'h-8'])
{{-- Para usar el logotipo real: copia tu archivo a public/images/logo.svg (o logo.png). --}}
@php
    $file = collect(['logo.svg', 'logo.png'])->first(fn ($f) => file_exists(public_path('images/'.$f)));
@endphp
@if ($file)
    <img src="{{ asset('images/'.$file) }}" alt="Lullage" class="{{ $class }} w-auto">
@else
    <span class="font-display text-2xl tracking-[0.12em] text-ink" aria-label="Lullage">LULLAGE</span>
@endif
