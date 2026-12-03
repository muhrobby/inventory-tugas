@extends('layouts.app')
@section('title', 'Barang')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold">Barang</h1><p class="mt-1 text-sm text-muted">Kelola data barang dan jumlah stok.</p></div>
        @can('products.create')<a href="{{ route('products.create') }}" class="btn btn-primary">Tambah Barang</a>@endcan
    </div>
    @include('partials.list-toolbar', ['route' => 'products.index', 'count' => $products->total(), 'paginated' => true])
    <div role="region" aria-label="Daftar barang" tabindex="0" class="table-shell">
        <table class="data-table whitespace-nowrap">
            <caption class="sr-only">Data barang inventory</caption>
            <thead class="bg-slate-50"><tr>@foreach (['SKU', 'Nama', 'Kategori', 'Supplier', 'Harga', 'Stok', 'Minimum', 'Status', 'Aksi'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($products as $product)
                    <tr class="border-t border-line">
                        <td class="p-4">{{ $product->sku }}</td><td class="p-4">{{ $product->name }}</td>
                        <td class="p-4">{{ $product->category_name }}</td><td class="p-4">{{ $product->supplier_name ?? '-' }}</td>
                        <td class="p-4">Rp {{ number_format($product->price, 2, ',', '.') }}</td>
                        <td class="p-4">{{ $product->stock }}</td><td class="p-4">{{ $product->minimum_stock }}</td>
                        <td class="p-4">{{ (int) $product->stock === 0 ? 'Habis' : ($product->stock <= $product->minimum_stock ? 'Menipis' : 'Aman') }}</td>
                        <td class="p-4">
                            @can('products.update')<a href="{{ route('products.edit', $product->id) }}" class="btn btn-secondary">Edit</a>@endcan
                            @can('products.delete')<form method="POST" action="{{ route('products.destroy', $product->id) }}" data-confirm="Hapus barang ini? Tindakan tidak dapat dibatalkan." class="inline-block">@csrf @method('DELETE')<button disabled data-delete-submit class="btn btn-danger" aria-label="Hapus {{ $product->name }}">Hapus</button></form>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="p-8 text-center text-muted">{{ $total === 0 ? 'Belum ada data.' : 'Tidak ada hasil sesuai filter. Coba ubah atau reset filter.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->onEachSide(1)->links('partials.pagination') }}
@endsection
