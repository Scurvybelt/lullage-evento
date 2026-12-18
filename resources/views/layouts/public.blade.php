@extends('layouts.base')

@section('body')
    <header class="border-b border-line bg-paper/90">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-5 py-4">
            <a href="{{ route('home') }}" aria-label="Lullage, inicio"><x-logo /></a>
            <span class="eyebrow hidden sm:block">Cosmética anti-manchas</span>
        </div>
    </header>

    <main id="contenido" class="mx-auto w-full max-w-5xl px-5 py-8 sm:py-12">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="mt-8 bg-ink text-paper">
        <div class="mx-auto flex max-w-5xl flex-col gap-2 px-5 py-6 text-xs sm:flex-row sm:justify-between">
            <span>© {{ date('Y') }} Lullage · even skin experts. Todos los derechos reservados.</span>
            <a href="{{ route('privacy') }}" class="underline hover:text-white">Aviso de privacidad</a>
        </div>
    </footer>
@endsection
