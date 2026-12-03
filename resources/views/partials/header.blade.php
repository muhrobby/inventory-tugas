<header class="flex min-h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 sm:px-7 md:min-h-[82px] xl:px-[42px]">
    <div class="flex min-w-0 items-center gap-3">
        <button id="menu-toggle" type="button" aria-controls="mobile-sidebar" aria-expanded="false" aria-haspopup="dialog" class="btn btn-secondary md:hidden">
            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            Menu
        </button>
        <p class="truncate text-xs text-muted">Halaman / <span class="font-semibold text-ink">@yield('title', 'Dashboard')</span></p>
    </div>
    <div class="flex min-w-0 items-center gap-3">
        <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-blue-50 font-semibold text-brand">{{ $currentUser->initials() }}</span>
        <div class="hidden min-w-0 sm:block">
            <p class="max-w-44 truncate text-xs font-semibold">{{ $currentUser->name }}</p>
            <p class="text-xs text-muted">{{ $currentRole }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary text-xs">Keluar</button>
        </form>
    </div>
</header>
