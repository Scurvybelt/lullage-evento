@extends('layouts.base')
@section('title', 'Acceso · Administración')
@section('body')
<main id="contenido" class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-5 py-10">
    <div class="mb-6 text-center"><x-logo class="mx-auto h-9" /><p class="eyebrow mt-3">Administración de eventos</p></div>
    <form method="POST" action="{{ route('admin.login.store') }}" class="card space-y-4">
        @csrf
        <div>
            <label for="email" class="label">Correo</label>
            <input id="email" name="email" type="email" required autofocus autocomplete="username" value="{{ old('email') }}" class="input @error('email') input-error @enderror">
            @error('email')<p class="error-text" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="label">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="size-4 accent-[#F0671A]"> Mantener sesión iniciada</label>
        <button class="btn-primary w-full">Entrar</button>
    </form>
</main>
@endsection
