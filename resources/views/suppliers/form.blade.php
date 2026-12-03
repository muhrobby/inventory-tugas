@extends('layouts.app')
@section('title', $supplier ? 'Edit Supplier' : 'Tambah Supplier')
@section('content')
    <h1 class="text-2xl font-bold">{{ $supplier ? 'Edit Supplier' : 'Tambah Supplier' }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">Isi nama supplier. Telepon dan alamat boleh dikosongkan.</p>
    <form method="POST" action="{{ $supplier ? route('suppliers.update', $supplier->id) : route('suppliers.store') }}" class="panel max-w-2xl space-y-5 sm:p-7">
        @csrf
        @if ($supplier) @method('PUT') @endif
        <div><label for="name" class="mb-1 block text-sm font-medium">Nama supplier (wajib)</label>
            <input id="name" name="name" required maxlength="150" value="{{ old('name', $supplier?->name) }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-error" class="min-h-11 w-full rounded-lg border border-line px-3">
            <p id="name-error" class="mt-1 text-sm text-red-700">@error('name'){{ $message }}@enderror</p>
        </div>
        <div><label for="phone" class="mb-1 block text-sm font-medium">Nomor telepon (opsional)</label>
            <input type="tel" id="phone" name="phone" maxlength="30" value="{{ old('phone', $supplier?->phone) }}" aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}" aria-describedby="phone-error" class="min-h-11 w-full rounded-lg border border-line px-3">
            <p id="phone-error" class="mt-1 text-sm text-red-700">@error('phone'){{ $message }}@enderror</p>
        </div>
        <div><label for="address" class="mb-1 block text-sm font-medium">Alamat (opsional)</label>
            <textarea id="address" name="address" maxlength="10000" rows="4" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}" aria-describedby="address-error" class="w-full rounded-lg border border-line p-3">{{ old('address', $supplier?->address) }}</textarea>
            <p id="address-error" class="mt-1 text-sm text-red-700">@error('address'){{ $message }}@enderror</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button class="btn btn-primary">Simpan Supplier</button>
            @can('suppliers.view')<a href="{{ route('suppliers.index') }}" class="btn btn-secondary">Kembali ke Supplier</a>@endcan
        </div>
    </form>
@endsection
