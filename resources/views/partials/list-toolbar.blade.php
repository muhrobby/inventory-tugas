<form method="GET" action="{{ route($route) }}" class="panel mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div><label for="q" class="mb-1 block font-medium">Cari</label><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150" class="min-h-11 w-full rounded-lg border border-line px-3"></div>
    @foreach ($fields as $key => $field)
        <div><label for="filter-{{ $key }}" class="mb-1 block font-medium">{{ $field['label'] }}</label><select id="filter-{{ $key }}" name="{{ $key }}" class="min-h-11 w-full rounded-lg border border-line bg-white px-3"><option value="">Semua</option>@foreach ($field['options'] as $value => $label)<option value="{{ $value }}" @selected((string) ($filters[$key] ?? '') === (string) $value)>{{ $label }}</option>@endforeach</select></div>
    @endforeach
    <div><label for="sort" class="mb-1 block font-medium">Urutkan</label><select id="sort" name="sort" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">@foreach ($sortOptions as $value => $label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'name_asc') === $value)>{{ $label }}</option>@endforeach</select></div>
    @if ($paginated)
        <div><label for="per-page" class="mb-1 block font-medium">Tampilkan</label><select id="per-page" name="per_page" class="min-h-11 w-full rounded-lg border border-line bg-white px-3">@foreach ([5, 10, 20, 50] as $size)<option value="{{ $size }}" @selected(($filters['per_page'] ?? 10) === $size)>{{ $size }} baris</option>@endforeach</select></div>
    @endif
    <div class="flex flex-wrap items-end gap-2"><button class="btn btn-primary">Terapkan</button><a class="btn btn-secondary" data-navigation href="{{ route($route, $paginated ? ['per_page' => $filters['per_page'] ?? 10] : []) }}">Reset</a></div>
</form>
<div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Filter aktif">
    <span>{{ $count }} hasil dari {{ $total }} data</span>
    @if (($filters['q'] ?? '') !== '')<span class="rounded-full bg-indigo-50 px-3 py-1">Cari: {{ $filters['q'] }}</span>@endif
    @foreach ($fields as $key => $field)
        @if (isset($filters[$key]))<span class="rounded-full bg-indigo-50 px-3 py-1">{{ $field['label'] }}: {{ $field['options'][$filters[$key]] ?? '' }}</span>@endif
    @endforeach
    @if (($filters['sort'] ?? 'name_asc') !== 'name_asc')<span class="rounded-full bg-indigo-50 px-3 py-1">Urutkan: {{ $sortOptions[$filters['sort']] }}</span>@endif
</div>
