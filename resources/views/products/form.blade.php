@extends('layouts.app')
@section('title', $product ? 'Edit Barang' : 'Tambah Barang')
@section('content')
    <h1 class="text-2xl font-bold">{{ $product ? 'Edit Barang' : 'Tambah Barang' }}</h1>
    <p class="mt-1 mb-6 text-sm text-muted">Isi data barang. SKU harus unik; stok menggunakan unit/pcs.</p>
    @if ($categories->isEmpty())<p role="alert" class="mb-4 rounded-lg bg-amber-50 p-4 text-amber-900">Belum ada kategori. Minta Admin menyiapkan kategori sebelum menyimpan barang.</p>@endif
    <form method="POST" action="{{ $product ? route('products.update', $product->id) : route('products.store') }}" class="panel max-w-3xl sm:p-7">
        @csrf
        @if ($product) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach (['sku' => 'SKU', 'name' => 'Nama barang'] as $field => $label)
                <div><label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }} (wajib)</label>
                    <input id="{{ $field }}" name="{{ $field }}" required maxlength="{{ $field === 'sku' ? 50 : 150 }}" value="{{ old($field, $product?->{$field}) }}" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-error" class="min-h-11 w-full rounded-lg border border-line px-3">
                    <p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">@error($field){{ $message }}@enderror</p>
                </div>
            @endforeach
            <div><label for="category_id" class="mb-1 block text-sm font-medium">Kategori (wajib)</label>
                <select id="category_id" name="category_id" required aria-describedby="category_id-error" aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
                </select><p id="category_id-error" class="mt-1 text-sm text-red-700">@error('category_id'){{ $message }}@enderror</p>
            </div>
            <div><label for="supplier_id" class="mb-1 block text-sm font-medium">Supplier (opsional)</label>
                <select id="supplier_id" name="supplier_id" aria-describedby="supplier_id-error" aria-invalid="{{ $errors->has('supplier_id') ? 'true' : 'false' }}" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">
                    <option value="">Tanpa supplier</option>
                    @foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $product?->supplier_id) === (string) $supplier->id)>{{ $supplier->name }}</option>@endforeach
                </select><p id="supplier_id-error" class="mt-1 text-sm text-red-700">@error('supplier_id'){{ $message }}@enderror</p>
            </div>
            @foreach (['price' => 'Harga (Rp)', 'stock' => 'Stok (unit/pcs)', 'minimum_stock' => 'Stok minimum'] as $field => $label)
                <div><label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }} (wajib)</label>
                    <input type="number" id="{{ $field }}" name="{{ $field }}" min="0" max="{{ $field === 'price' ? '999999999999.99' : '4294967295' }}" step="{{ $field === 'price' ? '0.01' : '1' }}" required value="{{ old($field, $product?->{$field} ?? 0) }}" aria-invalid="{{ $errors->has($field) ? 'true' : 'false' }}" aria-describedby="{{ $field }}-error" class="min-h-11 w-full rounded-lg border border-line px-3">
                    <p id="{{ $field }}-error" class="mt-1 text-sm text-red-700">@error($field){{ $message }}@enderror</p>
                </div>
            @endforeach
            <div class="sm:col-span-2"><label for="description" class="mb-1 block text-sm font-medium">Deskripsi (opsional)</label>
                <textarea id="description" name="description" maxlength="10000" rows="4" aria-describedby="description-error" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}" class="w-full rounded-lg border border-line p-3">{{ old('description', $product?->description) }}</textarea>
                <p id="description-error" class="mt-1 text-sm text-red-700">@error('description'){{ $message }}@enderror</p>
            </div>
        </div>
        <div class="mt-6 flex flex-wrap gap-3">
            <button @disabled($categories->isEmpty()) class="btn btn-primary disabled:cursor-not-allowed disabled:opacity-50">Simpan Barang</button>
            @can('products.view')<a href="{{ route('products.index') }}" class="btn btn-secondary">Kembali ke Barang</a>@endcan
        </div>
    </form>
@endsection
