@extends('layouts.base')

@section('body')
<div class="min-h-screen">
    <header class="border-b border-line bg-card print:hidden">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('admin.registrations.index') }}" aria-label="Panel Lullage"><x-logo class="h-7" /></a>
                <nav class="flex gap-1 text-sm" aria-label="Principal">
                    @foreach ([['admin.registrations.index', 'Registros', 'admin.registrations.*'], ['admin.events.index', 'Eventos', 'admin.events.*']] as [$route, $label, $match])
                        <a href="{{ route($route) }}" @class(['rounded-full px-4 py-2 font-medium', 'bg-ink text-paper' => request()->routeIs($match), 'text-muted hover:bg-sage' => ! request()->routeIs($match)])>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}" class="flex items-center gap-3 text-sm">
                @csrf
                <span class="hidden text-muted sm:inline">{{ auth()->user()->name }}</span>
                <button class="btn-ghost btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </header>

    <main id="contenido" class="mx-auto max-w-7xl px-4 py-6 sm:py-8">
        @if (session('status'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</div>
@endsection
