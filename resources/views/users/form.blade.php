@extends('layouts.app')
@section('title', $account ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('content')
    <h1 class="text-2xl font-bold">{{ $account ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">{{ $account ? 'Kosongkan password untuk mempertahankan password lama.' : 'Isi data akun dan pilih satu role.' }}</p>
    <form method="POST" action="{{ $account ? route('users.update', $account->id) : route('users.store') }}" class="panel max-w-2xl space-y-5 sm:p-7">
        @csrf
        @if ($account) @method('PUT') @endif
        @foreach (['name' => 'Nama', 'email' => 'Email'] as $field => $label)
            <div><label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }} (wajib)</label>
                <input type="{{ $field === 'email' ? 'email' : 'text' }}" id="{{ $field }}" name="{{ $field }}" required maxlength="{{ $field === 'email' ? 150 : 100 }}" value="{{ old($field, $account?->{$field}) }}" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-error" class="min-h-11 w-full rounded-lg border border-line px-3">
                <p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">@error($field){{ $message }}@enderror</p>
            </div>
        @endforeach
        <div><label for="role_id" class="mb-1 block text-sm font-medium">Role (wajib)</label>
            <select id="role_id" name="role_id" required aria-invalid="{{ $errors->has('role_id') ? 'true' : 'false' }}" aria-describedby="role_id-error" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">
                <option value="">Pilih role</option>@foreach ($roles as $role)<option value="{{ $role->id }}" @selected((string) old('role_id', $account?->role_id) === (string) $role->id)>{{ $role->name }}</option>@endforeach
            </select><p id="role_id-error" class="mt-1 text-sm text-red-700">@error('role_id'){{ $message }}@enderror</p>
        </div>
        <div><label for="password" class="mb-1 block text-sm font-medium">{{ $account ? 'Password baru (opsional)' : 'Password (wajib)' }}</label>
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" @required(! $account) aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-help password-error" class="min-h-11 w-full rounded-lg border border-line px-3">
            <p id="password-help" class="text-xs text-muted mt-1">Minimal 12 karakter, maksimal 72 byte. Perubahan role/password akun sendiri meminta login ulang.</p>
            <p id="password-error" class="mt-1 text-sm text-red-700">@error('password'){{ $message }}@enderror</p>
        </div>
        <div class="flex flex-wrap gap-3"><button class="btn btn-primary">Simpan Pengguna</button>@can('users.view')<a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali ke Pengguna</a>@endcan</div>
    </form>
@endsection
