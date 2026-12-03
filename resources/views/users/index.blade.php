@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold">Pengguna</h1><p class="mt-1 text-sm text-muted">Kelola akun dan role pengguna aplikasi.</p></div>
        @can('users.create')<a href="{{ route('users.create') }}" class="btn btn-primary">Tambah Pengguna</a>@endcan
    </div>
    @include('partials.list-toolbar', ['route' => 'users.index', 'count' => $users->total(), 'paginated' => true])
    <div role="region" aria-label="Daftar pengguna" tabindex="0" class="table-shell">
        <table class="data-table">
            <caption class="sr-only">Akun pengguna inventory</caption>
            <thead class="bg-slate-50"><tr>@foreach (['Nama', 'Email', 'Role', 'Aksi'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse ($users as $account)
                    <tr class="border-t border-line">
                        <td class="break-words p-4">{{ $account->name }}</td><td class="break-all p-4">{{ $account->email }}</td><td class="p-4">{{ $account->role_name }}</td>
                        <td class="whitespace-nowrap p-4">
                            @can('users.update')<a href="{{ route('users.edit', $account->id) }}" class="btn btn-secondary">Edit</a>@endcan
                            @if ((int) $account->id === (int) auth()->id())<span class="text-xs text-muted">Akun Anda</span>
                            @else
                                @can('users.delete')<form method="POST" action="{{ route('users.destroy', $account->id) }}" data-confirm="Hapus akun ini? Tindakan tidak dapat dibatalkan." class="inline-block">@csrf @method('DELETE')<button disabled data-delete-submit class="btn btn-danger" aria-label="Hapus {{ $account->name }}">Hapus</button></form>@endcan
                            @endif
                        </td>
                    </tr>
                @empty<tr><td colspan="4" class="p-8 text-center text-muted">{{ $total === 0 ? 'Belum ada data.' : 'Tidak ada hasil sesuai filter. Coba ubah atau reset filter.' }}</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $users->onEachSide(1)->links('partials.pagination') }}
@endsection
