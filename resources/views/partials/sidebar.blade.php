<div class="flex items-center gap-3 px-6 py-7">
    <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-[11px] bg-[#5d77e8] text-white">
        <svg viewBox="0 0 24 24" class="size-[23px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7M12 11v10"/></svg>
    </span>
    <div>
        <p class="text-xl font-bold tracking-tight">Inventra<span class="text-indigo-300">.</span></p>
        <p class="mt-1 text-[10px] font-semibold tracking-widest text-slate-300 uppercase">Inventory System</p>
    </div>
</div>
<nav aria-label="Menu utama" class="space-y-1 px-3">
    <p class="px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-300 uppercase">Menu Utama</p>
    @can('dashboard.view')
        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-3 {{ request()->routeIs('dashboard') ? 'border-l-[3px] border-indigo-300 bg-[#334b82] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">
            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-[19px]" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
            <span>Dashboard</span>
        </a>
    @endcan
    @foreach (['products.view' => 'Barang', 'categories.view' => 'Kategori', 'suppliers.view' => 'Supplier'] as $permission => $label)
        @can($permission)
            @php($moduleRoute = ['products.view' => 'products.index', 'categories.view' => 'categories.index', 'suppliers.view' => 'suppliers.index'][$permission])
            @if (Illuminate\Support\Facades\Route::has($moduleRoute))
                <a href="{{ route($moduleRoute) }}" @if(request()->routeIs(str_replace('.index', '.*', $moduleRoute))) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-3 {{ request()->routeIs(str_replace('.index', '.*', $moduleRoute)) ? 'border-l-[3px] border-indigo-300 bg-[#334b82] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">{{ $label }}</a>
            @else
                <div class="flex items-center justify-between gap-2 rounded-lg px-3 py-3 text-slate-200"><span>{{ $label }}</span><small class="text-[10px] text-slate-300">Segera tersedia</small></div>
            @endif
        @endcan
    @endforeach
</nav>
@canany(['users.view', 'roles.view'])
    <nav aria-label="Administrasi" class="mt-7 space-y-1 px-3">
        <p class="px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-300 uppercase">Administrasi</p>
        @foreach (['users.view' => 'Pengguna', 'roles.view' => 'Role & Permission'] as $permission => $label)
            @can($permission)
                @if ($permission === 'users.view')
                    <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-3 {{ request()->routeIs('users.*') ? 'border-l-[3px] border-indigo-300 bg-[#334b82] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">{{ $label }}</a>
                @else
                    <a href="{{ route('roles.index') }}" @if(request()->routeIs('roles.*')) aria-current="page" @endif class="flex items-center gap-3 rounded-lg px-3 py-3 {{ request()->routeIs('roles.*') ? 'border-l-[3px] border-indigo-300 bg-[#334b82] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">{{ $label }}</a>
                @endif
            @endcan
        @endforeach
    </nav>
@endcanany
<div class="mt-auto p-3">
    <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 p-3">
        <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-lg bg-indigo-100 font-bold text-indigo-700">{{ $currentUser->initials() }}</span>
        <div class="min-w-0"><p class="truncate text-xs font-semibold">{{ $currentUser->name }}</p><p class="text-xs text-slate-300">{{ $currentRole }}</p></div>
    </div>
</div>
