@extends('layouts.app')
@section('title', 'Supplier')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold">Supplier</h1><p class="mt-1 text-sm text-muted">Kelola data dan kontak supplier barang.</p></div>
        @can('suppliers.create')<a href="{{ route('suppliers.create') }}" class="btn btn-primary">Tambah Supplier</a>@endcan
    </div>
    @include('partials.list-toolbar', ['route' => 'suppliers.index', 'count' => $suppliers->total(), 'paginated' => true])
    <div role="region" aria-label="Daftar supplier" tabindex="0" class="table-shell">
        <table class="data-table">
            <caption class="sr-only">Data supplier inventory</caption>
            <thead class="bg-slate-50"><tr>@foreach (['Nama', 'Telepon', 'Alamat', 'Jumlah barang', 'Aksi'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr class="border-t border-line">
                        <td class="break-words p-4">{{ $supplier->name }}</td><td class="p-4">{{ $supplier->phone ?? '—' }}</td>
                        <td class="max-w-lg break-words p-4">{{ $supplier->address ?? '—' }}</td><td class="p-4">{{ $supplier->products_count }}</td>
                        <td class="whitespace-nowrap p-4">
                            @can('suppliers.update')<a href="{{ route('suppliers.edit', $supplier->id) }}" class="btn btn-secondary">Edit</a>@endcan
                            @can('suppliers.delete')
                                <form method="POST" action="{{ route('suppliers.destroy', $supplier->id) }}" data-confirm="Hapus supplier ini? Tindakan tidak dapat dibatalkan." class="inline-block">
                                    @csrf @method('DELETE')
                                    <button disabled data-delete-submit class="btn btn-danger" aria-label="Hapus {{ $supplier->name }}">Hapus</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-muted">{{ $total === 0 ? 'Belum ada data.' : 'Tidak ada hasil sesuai filter. Coba ubah atau reset filter.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $suppliers->onEachSide(1)->links('partials.pagination') }}
@endsection
