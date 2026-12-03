@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold">Kategori</h1><p class="mt-1 text-sm text-muted">Kelola kategori untuk mengelompokkan barang.</p></div>
        @can('categories.create')<a href="{{ route('categories.create') }}" class="btn btn-primary">Tambah Kategori</a>@endcan
    </div>
    @include('partials.list-toolbar', ['route' => 'categories.index', 'count' => $categories->total(), 'paginated' => true])
    <div role="region" aria-label="Daftar kategori" tabindex="0" class="table-shell">
        <table class="data-table">
            <caption class="sr-only">Data kategori inventory</caption>
            <thead class="bg-slate-50"><tr><th scope="col" class="p-4">Nama</th><th scope="col" class="p-4">Deskripsi</th><th scope="col" class="p-4">Jumlah barang</th><th scope="col" class="p-4">Aksi</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-t border-line">
                        <td class="break-words p-4">{{ $category->name }}</td><td class="max-w-lg break-words p-4">{{ $category->description ?? '—' }}</td><td class="p-4">{{ $category->products_count }}</td>
                        <td class="whitespace-nowrap p-4">
                            @can('categories.update')<a href="{{ route('categories.edit', $category->id) }}" class="btn btn-secondary">Edit</a>@endcan
                            @can('categories.delete')
                                <form method="POST" action="{{ route('categories.destroy', $category->id) }}" data-confirm="Hapus kategori ini? Tindakan tidak dapat dibatalkan." class="inline-block">
                                    @csrf @method('DELETE')
                                    <button disabled data-delete-submit class="btn btn-danger" aria-label="Hapus {{ $category->name }}">Hapus</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-muted">{{ $total === 0 ? 'Belum ada data.' : 'Tidak ada hasil sesuai filter. Coba ubah atau reset filter.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->onEachSide(1)->links('partials.pagination') }}
@endsection
