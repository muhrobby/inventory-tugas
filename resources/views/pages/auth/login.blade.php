@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
    <h1 id="login-title" class="text-2xl font-bold tracking-tight">Masuk</h1>
    <p class="mt-2 text-sm text-muted">Masuk untuk memantau barang dan stok inventory.</p>
    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5">
        @csrf
        <div>
            <label for="email" class="mb-2 block font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @if ($errors->has('email')) aria-describedby="email-error" @endif
                class="w-full rounded-lg border border-slate-300 px-3 py-3">
            @error('email')<p id="email-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-2 block font-medium">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                @if ($errors->has('password')) aria-describedby="password-error" @endif
                class="w-full rounded-lg border border-slate-300 px-3 py-3">
            @error('password')<p id="password-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-full">Masuk</button>
    </form>
@endsection
