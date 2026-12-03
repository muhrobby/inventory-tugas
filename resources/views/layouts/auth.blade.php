<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
    <main id="main-content" class="grid min-h-dvh place-items-center p-5">
        <section class="w-full max-w-[420px] rounded-[13px] border border-line bg-white p-7 shadow-panel sm:p-9" aria-labelledby="login-title">
            <p class="mb-7 text-xl font-bold tracking-tight text-navy">Inventra<span class="text-brand">.</span></p>
            @include('partials.alerts')
            @yield('content')
        </section>
    </main>
    <p id="navigation-loading" role="status" hidden class="fixed right-4 bottom-4 z-50 rounded-full border border-line bg-white px-5 py-3 shadow-panel"><span class="spinner" aria-hidden="true"></span> Memproses…</p>
</body>
</html>
