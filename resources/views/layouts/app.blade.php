<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
    @php
        $currentUser = auth()->user();
        $currentRole = Illuminate\Support\Facades\DB::table('roles')->where('id', $currentUser->role_id)->value('name');
    @endphp
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-white focus:p-3">Lewati ke konten</a>
    <aside class="fixed inset-y-0 left-0 hidden w-[244px] flex-col bg-navy text-white md:flex" aria-label="Sidebar desktop">
        @include('partials.sidebar')
    </aside>
    <dialog id="mobile-sidebar" aria-label="Navigasi inventory" class="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-[min(85vw,300px)] max-w-none border-0 bg-navy p-0 text-white backdrop:bg-slate-950/60">
        <div class="flex min-h-full flex-col">
        <button type="button" data-close-sidebar class="btn m-3 self-end border-white/30 text-white hover:bg-white/10">Tutup menu</button>
            @include('partials.sidebar')
        </div>
    </dialog>
    <div class="min-h-dvh min-w-0 md:ml-[244px]">
        @include('partials.header')
        <main id="main-content" tabindex="-1" class="mx-auto max-w-[1550px] p-4 sm:p-7 xl:px-[42px] xl:py-8">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
    <p id="navigation-loading" role="status" hidden class="fixed right-4 bottom-4 z-50 rounded-full border border-line bg-white px-5 py-3 shadow-panel"><span class="spinner" aria-hidden="true"></span> Memproses…</p>
</body>
</html>
