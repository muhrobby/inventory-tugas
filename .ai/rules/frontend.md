# Frontend inventory

- Stack disetujui: Laravel monolith, Blade template biasa, Tailwind CSS, MySQL. Gunakan dependency terpasang; dependency baru memerlukan persetujuan.
- Jangan gunakan Bootstrap, Flux, Blade component (`<x-...>`, `@component`, class component), atau UI component library.
- Gunakan `@extends`, `@section`, `@yield`, dan `@include`. Partial hanya untuk markup bersama; jangan membuat abstraksi setiap input, tombol, atau kartu.
- Login dan dashboard memakai server-rendered Blade serta JavaScript biasa untuk interaksi ringan. Jangan menambah SPA atau Livewire pada alur ini.
- Acuan visual: `docs/dashboard_inventory_preview.html`. Pertahankan identitas Inventra, sidebar navy, latar abu kebiruan, kartu putih, aksen biru, tabel bersih, dan responsivitas. Tidak perlu menyalin renderer JavaScript mockup.
- Gunakan Tailwind dan Vite lokal; jangan memuat aset UI dari CDN. Tidak perlu dependency ikon baru; SVG inline boleh.
- Semua teks UI berbahasa Indonesia. Form memiliki label, error terhubung ke field, fokus keyboard terlihat, dan CSRF. Jangan memantulkan password ke HTML.
- Pertahankan Fortify untuk autentikasi. Periksa permission di backend; penyembunyian menu saja bukan otorisasi.
- Statistik dashboard berasal dari DB. `stock <= minimum_stock` mencakup stok habis. Ringkasan Aman, Menipis, Habis harus saling eksklusif dan aman saat total nol.
- Jangan membuat tautan rusak atau CRUD palsu untuk modul belum tersedia. Sembunyikan menu tanpa izin; menu berizin tetapi belum tersedia boleh tampil sebagai teks noninteraktif berlabel `Segera tersedia`.
- Audit route, include, layout, test, import CSS, dan script sebelum membersihkan starter UI. Jangan menghapus file, test, atau dependency tanpa persetujuan yang sesuai.
- Tahap aktif: login sampai dashboard nyata, bukan seluruh CRUD MVP. Rencana harus mencantumkan file pasti, kontrak data, kode inti, tes perilaku, dan checklist visual; jangan menambahkan repository/service layer tanpa kebutuhan.
