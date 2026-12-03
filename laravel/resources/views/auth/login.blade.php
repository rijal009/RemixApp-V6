<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Login &amp; Level Akses — Inventa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
<header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/95 px-6 py-4 backdrop-blur-sm lg:px-10">
    <div class="flex items-center gap-2.5">
        <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-900 text-white">
            <svg viewBox="0 0 20 20" fill="none" class="h-4 w-4" aria-hidden="true">
                <rect x="3" y="3" width="6" height="6" rx="1.2" stroke="currentColor" stroke-width="1.7"/>
                <rect x="11" y="3" width="6" height="6" rx="1.2" stroke="currentColor" stroke-width="1.7"/>
                <rect x="3" y="11" width="14" height="6" rx="1.2" stroke="currentColor" stroke-width="1.7"/>
            </svg>
        </div>
        <span class="font-display text-lg font-bold tracking-tight text-slate-900">Inventa</span>
    </div>
    <span class="text-xs font-medium text-slate-500">Sistem Inventaris Aset &amp; Kontrol Level</span>
</header>

<main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-6 py-10">
    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
        {{-- Kiri: Matriks Level Akses --}}
        <div class="flex flex-col justify-between gap-6 lg:col-span-7">
            <div>
                <p class="mb-2 text-xs font-semibold text-blue-700">Otorisasi Berbasis Level Pengguna</p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    Kelola inventaris barang sesuai kewenangan tiap level akun.
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Mendukung tiga tingkatan akses terpisah: <strong>Admin</strong> (kontrol penuh &amp; manajemen level), <strong>Operator</strong> (tambah, ubah, dan status), serta <strong>Viewer</strong> (baca saja &amp; ekspor laporan).
                </p>
            </div>

            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-100 px-5 py-3.5">
                    <h2 class="font-display text-sm font-semibold text-slate-900">Matriks Hak Akses per Level</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pembatasan ditegakkan di antarmuka maupun middleware Laravel.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-slate-600">
                            <th class="px-4 py-2.5 font-semibold">Modul / Fitur</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-slate-900">Admin</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-slate-900">Operator</th>
                            <th class="px-3 py-2.5 text-center font-semibold text-slate-900">Viewer</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Dashboard, Grafik &amp; Pencarian Lanjutan</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Ekspor CSV &amp; Cetak Label QR</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Tambah, Ubah &amp; Pembaruan Status</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Hapus Aset Inventaris</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                            <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 font-medium text-slate-700">Manajemen Level Pengguna</td>
                            <td class="px-3 py-2.5 text-center font-semibold text-emerald-700">Ya</td>
                            <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                            <td class="px-3 py-2.5 text-center text-slate-400">—</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Kanan: Form Masuk --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 lg:col-span-5">
            <h2 class="font-display text-lg font-bold text-slate-900">Menu Login Akun</h2>
            <p class="mt-0.5 mb-5 text-xs text-slate-500">Masuk sesuai akun dan kata sandi Anda untuk mengakses Inventa.</p>

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Form Login --}}
            <form id="form-login" method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="login-email" class="mb-1 block text-xs font-semibold text-slate-700">Alamat Email</label>
                    <input id="login-email" type="email" name="email" value="{{ old('email') }}" required
                           placeholder="nama@perusahaan.com"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="login-password" class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi</label>
                    <input id="login-password" type="password" name="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-blue-600 focus:outline-none">
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-700">
                    <span>Ingat sesi masuk saya</span>
                </label>
                <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-800">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[11px] leading-relaxed text-slate-600">
                <strong class="font-semibold text-slate-800">Kontrol Level Akses:</strong> Hak akses akun (<strong>Admin</strong>, <strong>Operator</strong>, atau <strong>Viewer</strong>) dikelola oleh Administrator melalui menu <strong>Manajemen Level</strong>.
            </div>
        </section>
    </div>
</main>
</body>
</html>
