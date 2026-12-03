@extends('layouts.app')
@section('title', 'Role & Permission')
@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Role &amp; Permission</h1>
        <p class="mt-1 text-sm text-muted">Pilih role untuk melihat atau mengatur hak akses. Role bawaan tidak dapat ditambah atau dihapus.</p>
    </div>
    @include('partials.list-toolbar', ['route' => 'roles.index', 'count' => $roles->count(), 'paginated' => false])
    <ul class="space-y-3">
        @foreach ($roles as $role)
            <li class="panel">
                <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-secondary">{{ $role->name }} - Lihat Permission</a>
            </li>
        @endforeach
        @if ($roles->isEmpty())<li class="panel">Tidak ada hasil sesuai filter. Coba ubah atau reset filter.</li>@endif
    </ul>
@endsection
