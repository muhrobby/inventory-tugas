@extends('layouts.app')
@section('title', 'Permission Role')
@section('content')
    <div class="mb-5">
        <h1 class="text-2xl font-bold">Permission: {{ $role->name }}</h1>
        <p class="mt-1 text-sm text-muted">Perubahan berlaku pada request berikutnya. Tanpa Lihat Dashboard, role tidak dapat membuka dashboard.</p>
    </div>
    @if ($role->name === 'Admin')
        <p class="mb-5 rounded-lg bg-blue-50 p-4 text-sm text-blue-900">Lihat dan Atur Role &amp; Permission Admin selalu dipertahankan.</p>
    @endif
    @php
        $oldSelection = old('permissions', session()->hasOldInput() ? [] : $selected);
        $chosen = is_array($oldSelection) ? array_map('intval', array_filter($oldSelection, fn ($value) => is_int($value) || is_string($value))) : [];
    @endphp
    <form method="POST" action="{{ route('roles.update', $role->id) }}" class="space-y-5">
        @csrf
        @method('PUT')
        @foreach ($groups as $module => $permissions)
            <fieldset class="panel">
                <legend class="px-2 font-semibold">{{ ['dashboard' => 'Dashboard', 'products' => 'Barang', 'categories' => 'Kategori', 'suppliers' => 'Supplier', 'users' => 'Pengguna', 'roles' => 'Role & Permission'][$module] }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label for="permission-{{ $permission->id }}" class="flex min-h-11 items-center gap-3">
                            <input type="checkbox" id="permission-{{ $permission->id }}" name="permissions[]" value="{{ $permission->id }}" @checked(in_array((int) $permission->id, $chosen, true) || in_array((int) $permission->id, $protected, true)) @disabled(! auth()->user()->can('roles.update') || in_array((int) $permission->id, $protected, true)) class="size-5 accent-indigo-600">
                            <span>{{ $permission->label }}@if (in_array((int) $permission->id, $protected, true)) <small>(dikunci)</small>@endif</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <div class="flex flex-wrap gap-3">
            @can('roles.update')
                <button class="btn btn-primary">Simpan Permission</button>
            @endcan
            <a href="{{ route('roles.index') }}" class="btn btn-secondary">Kembali ke Role</a>
        </div>
    </form>
@endsection
