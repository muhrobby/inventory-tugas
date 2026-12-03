@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-3xl font-bold tracking-tight text-navy sm:text-[34px]">Dashboard</h1>
            <p class="mt-2 max-w-[65ch] text-sm leading-6 text-muted">Pantau kondisi barang dan stok inventory secara ringkas.</p>
        </div>
        <p class="rounded-lg border border-line bg-white px-3.5 py-2.5 text-xs font-medium text-muted">{{ now()->locale('id')->translatedFormat('d F Y') }}</p>
    </div>
    <div class="mb-8 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:gap-4">
        @foreach ([
            ['Total Barang', $totalProducts, 'item terdaftar', 'bg-blue-50 text-blue-700'],
            ['Total Kategori', $totalCategories, 'kategori aktif', 'bg-purple-50 text-purple-700'],
            ['Total Supplier', $totalSuppliers, 'supplier terdaftar', 'bg-emerald-50 text-emerald-700'],
            ['Stok Menipis', $thinStockCount, 'perlu diperhatikan', 'bg-amber-50 text-amber-700'],
        ] as [$label, $count, $hint, $tone])
            <section class="panel transition-colors hover:border-slate-300 sm:min-h-[142px] xl:p-5" aria-label="{{ $label }}">
                <div class="flex items-center justify-between gap-3"><h2 class="text-[13px] font-semibold text-muted">{{ $label }}</h2><span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-lg {{ $tone }}">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        @switch($loop->index)
                            @case(0)<path d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10"/>@break
                            @case(1)<path d="M20 13 12 21 3 12V3h9l8 8c1 1 1 2 0 2Z"/><circle cx="7.5" cy="7.5" r="1"/>@break
                            @case(2)<path d="M3 6h12v11H3zM15 10h4l3 4v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>@break
                            @case(3)<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5m0 3v.1"/>@break
                        @endswitch
                    </svg>
                </span></div>
                <p class="mt-5 flex flex-wrap items-baseline gap-x-2 gap-y-1"><strong class="text-3xl leading-none tracking-tight tabular-nums text-navy">{{ number_format($count, 0, ',', '.') }}</strong><small class="text-xs text-muted">{{ $hint }}</small></p>
            </section>
        @endforeach
    </div>
    <div class="grid min-w-0 items-start gap-4 xl:grid-cols-[minmax(0,1fr)_300px] xl:gap-5">
        <section class="table-shell min-w-0" aria-labelledby="attention-title">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-5 sm:px-6">
                <div><h2 id="attention-title" class="text-base font-bold text-navy">Stok Perlu Perhatian</h2><p class="mt-1.5 text-xs leading-5 text-muted">Barang dengan stok mencapai atau di bawah batas minimum</p></div>
                @can('products.view')
                    @if (Illuminate\Support\Facades\Route::has('products.index'))
                        <a href="{{ route('products.index') }}" class="text-xs font-semibold text-brand">Lihat Semua Barang</a>
                    @else
                        <span class="text-xs text-muted">Daftar barang segera tersedia</span>
                    @endif
                @endcan
            </div>
            <div class="overflow-x-auto" role="region" aria-label="Tabel stok perlu perhatian" tabindex="0">
                <table class="w-full min-w-[620px] border-collapse whitespace-nowrap text-left text-xs">
                    <caption class="sr-only">Maksimal lima barang dengan stok mencapai atau di bawah minimum</caption>
                    <thead class="bg-slate-50 text-[10px] tracking-wide text-muted uppercase"><tr>
                        @foreach (['SKU', 'Nama Barang', 'Stok', 'Minimum', 'Status'] as $column)<th scope="col" class="px-5 py-3.5">{{ $column }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                        @forelse ($attentionProducts as $product)
                            <tr class="border-t border-line transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-semibold tabular-nums text-muted">{{ $product->sku }}</td>
                                <td class="max-w-64 truncate px-5 py-4 font-semibold text-ink">{{ $product->name }}</td>
                                <td class="px-5 py-4 font-medium tabular-nums">{{ $product->stock }}</td><td class="px-5 py-4 tabular-nums">{{ $product->minimum_stock }}</td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold {{ (int) $product->stock === 0 ? 'bg-rose-50 text-rose-700' : 'bg-orange-50 text-orange-800' }}">{{ (int) $product->stock === 0 ? 'Habis' : 'Menipis' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-12 text-center text-muted">Belum ada barang yang perlu perhatian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <aside class="rounded-xl border border-line bg-white p-5 shadow-panel sm:p-6" aria-labelledby="stock-summary-title">
            <h2 id="stock-summary-title" class="text-base font-bold text-navy">Ringkasan Stok</h2>
            <p class="mt-1.5 text-xs text-muted">Distribusi kondisi barang</p>
            @foreach ([['Stok Aman', $safeStockCount, 'safe', 'bg-emerald-500'], ['Stok Menipis', $thinStockCount, 'low', 'bg-amber-500'], ['Stok Habis', $emptyStockCount, 'out', 'bg-rose-500']] as [$label, $count, $status, $color])
                @php($percentage = $totalProducts > 0 ? round($count / $totalProducts * 100, 2) : 0)
                <div class="mt-5">
                    <div class="mb-2 flex justify-between gap-2 text-xs">
                        @can('products.view')<a class="text-muted underline-offset-2 hover:underline" href="{{ route('products.index', ['status' => $status]) }}" data-navigation>{{ $label }}</a>@else<span class="text-muted">{{ $label }}</span>@endcan
                        <strong class="tabular-nums">{{ $count }} barang</strong>
                    </div>
                    <div role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}" aria-valuetext="{{ $count }} dari {{ $totalProducts }} barang" class="h-[7px] overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $color }}" style="width: {{ $percentage }}%"></div></div>
                </div>
            @endforeach
            <p class="mt-6 rounded-lg bg-blue-50 p-3.5 text-xs leading-5 text-blue-900">Stok menipis mencakup barang yang mencapai batas minimum. Stok habis ditampilkan terpisah pada ringkasan ini.</p>
        </aside>
    </div>
    <p class="mt-6 text-center text-xs text-muted">Inventra • Sistem Informasi Inventory</p>
@endsection
