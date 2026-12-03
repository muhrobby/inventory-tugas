@extends('layouts.app')
@section('title', $category ? 'Edit Kategori' : 'Tambah Kategori')
@section('content')
    <h1 class="text-2xl font-bold">{{ $category ? 'Edit Kategori' : 'Tambah Kategori' }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">Nama kategori harus unik. Deskripsi boleh dikosongkan.</p>
    <form method="POST" action="{{ $category ? route('categories.update', $category->id) : route('categories.store') }}" class="panel max-w-2xl space-y-5 sm:p-7">
        @csrf
        @if ($category) @method('PUT') @endif
        <div><label for="name" class="mb-1 block text-sm font-medium">Nama kategori (wajib)</label>
            <input id="name" name="name" required maxlength="100" value="{{ old('name', $category?->name) }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-error" class="min-h-11 w-full rounded-lg border border-line px-3">
            <p id="name-error" class="mt-1 text-sm text-red-700">@error('name'){{ $message }}@enderror</p>
        </div>
        <div><label for="description" class="mb-1 block text-sm font-medium">Deskripsi (opsional)</label>
            <textarea id="description" name="description" maxlength="10000" rows="4" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}" aria-describedby="description-error" class="w-full rounded-lg border border-line p-3">{{ old('description', $category?->description) }}</textarea>
            <p id="description-error" class="mt-1 text-sm text-red-700">@error('description'){{ $message }}@enderror</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button class="btn btn-primary">Simpan Kategori</button>
            @can('categories.view')<a href="{{ route('categories.index') }}" class="btn btn-secondary">Kembali ke Kategori</a>@endcan
        </div>
    </form>
@endsection
