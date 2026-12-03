<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'InventaApp — Sistem Manajemen Inventaris')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-[#ECF0F5] text-slate-900 antialiased">
{{-- Page Loading Overlay --}}
<div id="inventa-page-loader"
     class="no-print fixed inset-0 z-50 flex flex-col items-center justify-center bg-gradient-to-br from-[#F2F4F6] via-[#ECEEEF] to-[#E4E7EA] transition-opacity duration-300"
     role="status"
     aria-live="polite">
    <div class="relative flex h-24 w-24 items-center justify-center rounded-full border border-white/90 bg-gradient-to-br from-[#F5F7F8] to-[#E6E9EC] shadow-[0_14px_28px_rgba(15,23,42,0.13),0_4px_10px_rgba(15,23,42,0.07),inset_0_2px_3px_rgba(255,255,255,0.95)]">
        <svg viewBox="0 0 64 64" class="h-14 w-14 animate-spin" style="animation-duration:1s;" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="bladeMintA" x1="32" y1="6" x2="58" y2="32" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#0EB983"/>
                    <stop offset="100%" stop-color="#1ED79C"/>
                </linearGradient>
                <linearGradient id="bladeMintB" x1="58" y1="32" x2="14" y2="54" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#1ED79C"/>
                    <stop offset="100%" stop-color="#6EE7C3" stop-opacity="0.45"/>
                </linearGradient>
                <linearGradient id="bladeMintC" x1="14" y1="54" x2="10" y2="16" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#6EE7C3" stop-opacity="0.45"/>
                    <stop offset="100%" stop-color="#6EE7C3" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <path d="M 10 22 A 24 24 0 0 0 18 51" stroke="url(#bladeMintC)" stroke-width="6.5" stroke-linecap="round"/>
            <path d="M 18 51 A 24 24 0 0 0 56 32" stroke="url(#bladeMintB)" stroke-width="6.5" stroke-linecap="round"/>
            <path d="M 56 32 A 24 24 0 0 0 32 8" stroke="url(#bladeMintA)" stroke-width="6.5" stroke-linecap="round"/>
            <circle cx="32" cy="8" r="3.25" fill="#0EB983"/>
        </svg>
    </div>
    <p class="mt-5 font-display text-base font-normal tracking-wide text-slate-700">Memuat halaman...</p>
    <p class="mt-1 text-xs font-medium tracking-wider text-slate-400 uppercase">InventaApp</p>
</div>
<div class="flex min-h-screen flex-col">
    {{-- Sticky AdminLTE Top Navbar --}}
    <header class="no-print sticky top-0 z-30 flex h-14 shrink-0 items-stretch bg-[#3C8DBC] text-white shadow-xs">
        <div class="hidden w-64 shrink-0 items-center justify-center bg-[#367FA9] px-5 lg:flex">
            <a href="{{ route('dashboard') }}" class="font-display text-lg tracking-tight text-white whitespace-nowrap">
                <span class="font-bold">Inventa</span><span class="font-normal text-white/85">App</span>
            </a>
        </div>

        <div class="flex min-w-0 flex-1 items-center justify-between gap-4 px-4 sm:px-5">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="font-display text-base text-white whitespace-nowrap lg:hidden">
                    <span class="font-bold">Inventa</span><span class="font-normal text-white/85">App</span>
                </a>
                <span class="hidden text-xs font-medium text-white/85 lg:inline">
                    Sistem Informasi Inventaris
                </span>
            </div>

            @auth
                @php
                    $parts = preg_split('/\s+/', trim(auth()->user()->name));
                    $initials = count($parts) >= 2
                        ? strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1))
                        : strtoupper(substr(auth()->user()->name, 0, 2));
                @endphp
                <div class="flex shrink-0 items-center gap-3 sm:gap-4">
                    <div class="hidden items-center gap-2 text-xs font-medium text-white sm:flex">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/20 font-display text-[11px] font-bold text-white">
                            {{ $initials }}
                        </span>
                        <span class="max-w-[240px] truncate whitespace-nowrap">
                            {{ auth()->user()->name }} — {{ strtolower(auth()->user()->roleLabel()) }}
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded px-2.5 py-1.5 text-xs font-medium text-white transition-colors hover:bg-[#367FA9] whitespace-nowrap">
                            <span>LOGOUT</span>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <div class="flex min-w-0 flex-1">
        {{-- Sticky Dark Sidebar Desktop --}}
        <aside class="no-print hidden w-64 shrink-0 flex-col bg-[#222D32] text-[#B8C7CE] lg:sticky lg:top-14 lg:flex lg:h-[calc(100vh-3.5rem)] lg:overflow-y-auto">
            @auth
                @php
                    $parts = preg_split('/\s+/', trim(auth()->user()->name));
                    $initials = count($parts) >= 2
                        ? strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1))
                        : strtoupper(substr(auth()->user()->name, 0, 2));
                @endphp
                <div class="flex items-center gap-3 border-b border-[#1A2226] px-4 py-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#3C8DBC] font-display text-xs font-bold text-white">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-[#8AA4AF]">Level: {{ auth()->user()->roleLabel() }}</p>
                    </div>
                </div>
            @endauth

            <div class="bg-[#1A2226] px-4 py-2 text-[10px] font-semibold tracking-wider text-[#4B646F] uppercase">
                MAIN NAVIGATION
            </div>

            <nav class="flex-1 py-2 text-xs font-medium" aria-label="Menu utama">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                    <span>DASHBOARD</span>
                </a>
                <a href="{{ route('barangs.index') }}"
                   class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('barangs.index') && request('view') !== 'qr-cards' ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                    <span>DATA BARANG</span>
                </a>
                <a href="{{ route('barangs.index', ['view' => 'qr-cards']) }}"
                   class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('barangs.index') && request('view') === 'qr-cards' ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                    <span>GALERI &amp; LABEL QR</span>
                </a>
                <a href="{{ route('barangs.history') }}"
                   class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('barangs.history') ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                    <span>RIWAYAT PERUBAHAN</span>
                </a>
                <a href="{{ route('barangs.exportCsv', request()->query()) }}"
                   class="flex items-center gap-3 px-4 py-3 text-[#B8C7CE] transition-colors hover:bg-[#1E282C] hover:text-white">
                    <span>EKSPOR CSV</span>
                </a>
                @if (auth()->check() && auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('users.*') ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                        <span>MANAJEMEN LEVEL</span>
                    </a>
                    <a href="{{ route('database.index') }}"
                       class="flex items-center gap-3 px-4 py-3 transition-colors {{ request()->routeIs('database.*') ? 'bg-[#1E282C] text-white shadow-[inset_3px_0_0_#3C8DBC]' : 'text-[#B8C7CE] hover:bg-[#1E282C] hover:text-white' }}">
                        <span>BACKUP &amp; DATABASE</span>
                    </a>
                @endif
            </nav>

            @auth
                <div class="mt-auto border-t border-[#1A2226] bg-[#1A2226]/70">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 px-4 py-3.5 text-left text-xs font-medium text-[#B8C7CE] transition-colors hover:bg-[#1E282C] hover:text-white">
                            <span>LOGOUT</span>
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        {{-- Main Content Canvas --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-5 sm:px-6">
                {{-- AdminLTE Page Header & Breadcrumb --}}
                <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-baseline gap-2.5">
                        <h1 class="font-display text-2xl font-medium tracking-tight text-slate-900">
                            @yield('page_title', 'Dashboard')
                        </h1>
                        <span class="text-xs text-slate-500">
                            @yield('page_subtitle', 'Panel Kontrol Inventaris')
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-slate-600">
                            <a href="{{ route('dashboard') }}" class="font-medium text-slate-700 hover:text-[#3C8DBC]">Home</a>
                            <span class="text-slate-400" aria-hidden="true">&gt;</span>
                            <span class="text-slate-500">@yield('page_title', 'Dashboard')</span>
                        </nav>

                        @if (auth()->check() && auth()->user()->canManageInventory() && request()->routeIs('barangs.index') && request('view') !== 'qr-cards')
                            <a href="{{ route('barangs.create') }}"
                               class="inline-flex items-center gap-1.5 rounded bg-[#00A65A] px-3.5 py-2 text-xs font-medium text-white transition-colors hover:bg-[#009551] whitespace-nowrap">
                                + Tambah Barang
                            </a>
                        @endif
                    </div>
                </div>

                <div id="inventa-op-progress"
                     class="no-print mb-5 hidden rounded-lg border border-emerald-200 bg-white px-4 py-3 shadow-xs"
                     role="progressbar"
                     aria-valuemin="0"
                     aria-valuemax="100">
                    <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-[#0EB983]"></span>
                            <span id="inventa-op-label" class="font-medium text-slate-700">Memproses...</span>
                        </div>
                        <span id="inventa-op-pct" class="font-mono text-[11px] font-semibold text-emerald-700 tabular-nums">0%</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-emerald-100">
                        <div id="inventa-op-bar" class="h-full rounded-full bg-gradient-to-r from-[#0EB983] via-[#1ED79C] to-[#00A65A] transition-all duration-200" style="width: 0%"></div>
                    </div>
                </div>

                @if (session('success'))
                    <div class="no-print mb-5 rounded-sm border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="no-print mb-5 rounded-sm border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-700">
                        <p class="font-semibold">Mohon periksa kembali input Anda:</p>
                        <ul class="mt-1 list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</div>
@stack('scripts')
<script>
    window.addEventListener('load', function () {
        const loader = document.getElementById('inventa-page-loader');
        if (!loader) return;
        loader.classList.add('opacity-0', 'pointer-events-none');
        setTimeout(() => loader.remove(), 320);
    });

    (function () {
        const box = document.getElementById('inventa-op-progress');
        const labelEl = document.getElementById('inventa-op-label');
        const pctEl = document.getElementById('inventa-op-pct');
        const barEl = document.getElementById('inventa-op-bar');
        if (!box || !labelEl || !pctEl || !barEl) return;

        let timer = null;
        function startProgress(label, autoFinish) {
            if (timer) clearInterval(timer);
            labelEl.textContent = label;
            box.classList.remove('hidden');
            let pct = 15;
            barEl.style.width = pct + '%';
            pctEl.textContent = pct + '%';

            timer = setInterval(() => {
                pct = Math.min(autoFinish ? 100 : 92, pct + (pct < 70 ? 18 : 8));
                barEl.style.width = pct + '%';
                pctEl.textContent = pct + '%';
                if (autoFinish && pct >= 100) {
                    clearInterval(timer);
                    setTimeout(() => {
                        box.classList.add('hidden');
                        barEl.style.width = '0%';
                    }, 450);
                }
            }, 140);
        }

        document.addEventListener('click', function (e) {
            const link = e.target.closest('a[href*="export-csv"]');
            if (link) {
                startProgress('Mengekspor data inventaris ke CSV...', true);
            }
        });

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const action = form.getAttribute('action') || '';
            if (action.includes('logout')) return;
            if (action.includes('database') || action.includes('barangs') || action.includes('users')) {
                startProgress('Menyinkronkan data dengan server...', false);
            }
        });
    })();
</script>
</body>
</html>
