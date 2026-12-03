@extends('layouts.app')

@section('title', 'Daftar Inventaris — Inventa')
@section('page_title', 'Daftar Inventaris')

@php
    $activeView = $viewMode === 'qr-cards' ? 'qr-cards' : 'table';
    $statusSurface = [
        'Tersedia' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'Digunakan' => 'border-blue-200 bg-blue-50 text-blue-700',
        'Perbaikan' => 'border-amber-200 bg-amber-50 text-amber-700',
        'Rusak' => 'border-red-200 bg-red-50 text-red-700',
        'Hilang' => 'border-rose-200 bg-rose-50 text-rose-800',
    ];
@endphp

@section('content')
    {{-- Register Header & Filter Toolbar --}}
    <section class="no-print mb-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-display text-base font-semibold text-slate-900">
                        {{ $activeView === 'qr-cards' ? 'Galeri & Label QR' : 'Daftar Inventaris' }}
                    </h2>
                    <span class="font-mono text-xs text-slate-500 tabular-nums">· {{ $barangs->total() }} unit</span>
                </div>
                <p class="mt-0.5 text-xs text-slate-500">Kelola aset, lacak nomor seri unik, ubah status operasional, dan cetak label QR.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-0.5 rounded-lg border border-slate-200 bg-slate-100 p-0.5">
                    <a href="{{ route('barangs.index', array_merge(request()->except('view'), ['view' => 'table'])) }}"
                       class="rounded-md px-2.5 py-1.5 text-xs font-medium {{ $activeView === 'table' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600' }}">
                        Tabel
                    </a>
                    <a href="{{ route('barangs.index', array_merge(request()->except('view'), ['view' => 'qr-cards'])) }}"
                       class="rounded-md px-2.5 py-1.5 text-xs font-medium {{ $activeView === 'qr-cards' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600' }}">
                        Galeri
                    </a>
                </div>
                <button type="button" onclick="window.print()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Cetak
                </button>
                <a href="{{ route('barangs.exportCsv', request()->query()) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ekspor CSV
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('barangs.index') }}" class="space-y-3 bg-slate-50/50 px-5 py-3.5">
            <input type="hidden" name="view" value="{{ $activeView }}">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, model, SN, pengguna..."
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs sm:max-w-xs focus:border-blue-600 focus:outline-none">
                    <select name="sort" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-medium text-slate-700">
                        <option value="tanggal-desc" @selected(request('sort', 'tanggal-desc') === 'tanggal-desc')>Tanggal Terbaru</option>
                        <option value="tanggal-asc" @selected(request('sort') === 'tanggal-asc')>Tanggal Terlama</option>
                        <option value="nama-asc" @selected(request('sort') === 'nama-asc')>Nama Barang (A–Z)</option>
                        <option value="nama-desc" @selected(request('sort') === 'nama-desc')>Nama Barang (Z–A)</option>
                        <option value="model-asc" @selected(request('sort') === 'model-asc')>Model Barang (A–Z)</option>
                        <option value="status" @selected(request('sort') === 'status')>Status Barang</option>
                    </select>
                    <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white hover:bg-slate-800">
                        Cari
                    </button>
                    @if (request()->hasAny(['q', 'status', 'nama_barang', 'model_barang', 'sn_barang', 'pengguna', 'status_barang']))
                        <a href="{{ route('barangs.index', ['view' => $activeView]) }}" class="text-xs font-medium text-blue-700 hover:underline">
                            Reset
                        </a>
                    @endif
                </div>

                {{-- Filter Status Tab --}}
                <div class="flex items-center gap-1 overflow-x-auto rounded-lg border border-slate-200 bg-slate-100 p-1">
                    @foreach (array_merge(['Semua'], $statuses) as $st)
                        <a href="{{ route('barangs.index', array_merge(request()->except(['status', 'page']), ['status' => $st])) }}"
                           class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium whitespace-nowrap {{ request('status', 'Semua') === $st ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <span>{{ $st }}</span>
                            <span class="font-mono text-[11px] text-slate-400 tabular-nums">{{ $statusCounts[$st] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Pencarian Lanjutan Multi-Kolom --}}
            <details @if(request()->hasAny(['nama_barang', 'model_barang', 'sn_barang', 'pengguna', 'status_barang'])) open @endif class="rounded-lg border border-slate-200 bg-white p-3.5">
                <summary class="cursor-pointer text-xs font-semibold text-slate-800">Pencarian Lanjutan Multi-Kolom</summary>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="text" name="nama_barang" value="{{ request('nama_barang') }}" placeholder="Nama barang" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                    <input type="text" name="model_barang" value="{{ request('model_barang') }}" placeholder="Model barang" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                    <input type="text" name="sn_barang" value="{{ request('sn_barang') }}" placeholder="SN barang" class="rounded-lg border border-slate-200 px-3 py-1.5 font-mono text-xs">
                    <input type="text" name="pengguna" value="{{ request('pengguna') }}" placeholder="Pengguna" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs">
                    <select name="status_barang" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}" @selected(request('status_barang') === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                    <select name="match" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs">
                        <option value="all" @selected(request('match', 'all') === 'all')>Semua Kriteria (AND)</option>
                        <option value="any" @selected(request('match') === 'any')>Salah Satu (OR)</option>
                    </select>
                </div>
            </details>
        </form>
    </section>

    @if ($activeView === 'table')
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold text-slate-600">
                            <th class="w-12 px-3 py-3 font-mono text-[11px] text-slate-400">No.</th>
                            <th class="px-3 py-3">Gambar</th>
                            <th class="px-3.5 py-3">Nama Barang</th>
                            <th class="px-3.5 py-3">Model Barang</th>
                            <th class="px-3.5 py-3">SN Barang</th>
                            <th class="px-3.5 py-3">Pengguna</th>
                            <th class="px-3.5 py-3">QR Code</th>
                            <th class="px-3.5 py-3">Tanggal</th>
                            <th class="px-3.5 py-3">Status Barang</th>
                            <th class="no-print px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($barangs as $index => $barang)
                            <tr class="hover:bg-slate-50/90">
                                <td class="px-3 py-3 font-mono text-xs text-slate-400 tabular-nums">
                                    {{ str_pad((string) ($barangs->firstItem() + $index), 2, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-3 py-3">
                                    @if ($barang->gambar)
                                        <img src="{{ asset('storage/' . $barang->gambar) }}" alt="{{ $barang->nama_barang }}" class="h-11 w-11 rounded-md border border-slate-200 object-cover">
                                    @else
                                        <div class="flex h-11 w-11 items-center justify-center rounded-md border border-slate-200 bg-slate-100 text-[10px] text-slate-400">Foto</div>
                                    @endif
                                </td>
                                <td class="px-3.5 py-3 font-semibold text-slate-900">
                                    <a href="{{ route('barangs.show', $barang) }}" class="hover:text-blue-700 hover:underline">
                                        {{ $barang->nama_barang }}
                                    </a>
                                </td>
                                <td class="px-3.5 py-3 text-[13px] text-slate-600">{{ $barang->model_barang }}</td>
                                <td class="px-3.5 py-3 whitespace-nowrap">
                                    <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-xs font-medium text-slate-800">{{ $barang->sn_barang }}</span>
                                </td>
                                <td class="px-3.5 py-3 text-[13px]">
                                    {{ $barang->pengguna ?: '— Belum ditugaskan' }}
                                </td>
                                <td class="px-3.5 py-3">
                                    <a href="{{ route('barangs.show', $barang) }}" class="inline-flex rounded-lg border border-slate-200 bg-white p-1 hover:border-blue-400">
                                        {!! QrCode::size(36)->generate($barang->qrcode) !!}
                                    </a>
                                </td>
                                <td class="px-3.5 py-3 font-mono text-xs text-slate-600 tabular-nums whitespace-nowrap">
                                    {{ $barang->tanggal?->format('Y-m-d') }}
                                </td>
                                <td class="px-3.5 py-3 whitespace-nowrap">
                                    @if (auth()->user()->canManageInventory())
                                        <form method="POST" action="{{ route('barangs.updateStatus', $barang) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status_barang" onchange="this.form.submit()"
                                                    class="rounded-lg border px-2.5 py-1.5 text-xs font-medium {{ $statusSurface[$barang->status_barang] ?? 'border-slate-200 bg-white' }}">
                                                @foreach ($statuses as $st)
                                                    <option value="{{ $st }}" @selected($barang->status_barang === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <span class="inline-block rounded-lg border px-2.5 py-1 text-xs font-medium {{ $statusSurface[$barang->status_barang] ?? 'border-slate-200 bg-white' }}">
                                            {{ $barang->status_barang }}
                                        </span>
                                    @endif
                                </td>
                                {{-- Bagian Aksi tanpa menu Digunakan: Detail/Riwayat, Ubah (Admin/Operator), Hapus (Admin) --}}
                                <td class="no-print px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center divide-x divide-slate-200 overflow-hidden rounded-lg border border-slate-200 bg-white">
                                        <a href="{{ route('barangs.show', $barang) }}" class="px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                                            Detail
                                        </a>
                                        @if (auth()->user()->canManageInventory())
                                            <a href="{{ route('barangs.edit', $barang) }}" class="px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 hover:text-blue-700">
                                                Ubah
                                            </a>
                                        @endif
                                        @if (auth()->user()->canDeleteInventory())
                                            <form method="POST" action="{{ route('barangs.destroy', $barang) }}" onsubmit="return confirm('Hapus barang {{ $barang->nama_barang }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-sm text-slate-500">
                                    Belum ada data inventaris yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="no-print border-t border-slate-200 bg-slate-50/70 px-4 py-3">
                {{ $barangs->links() }}
            </div>
        </div>
    @else
        {{-- Galeri & Label QR --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($barangs as $barang)
                <article class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div>
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 p-4">
                            @if ($barang->gambar)
                                <img src="{{ asset('storage/' . $barang->gambar) }}" alt="{{ $barang->nama_barang }}" class="h-20 w-20 rounded-md border border-slate-200 bg-white object-cover">
                            @else
                                <div class="flex h-20 w-20 items-center justify-center rounded-md border border-slate-200 bg-white text-xs text-slate-400">Foto</div>
                            @endif
                            <a href="{{ route('barangs.show', $barang) }}" class="rounded-lg border border-slate-200 bg-white p-1.5">
                                {!! QrCode::size(68)->generate($barang->qrcode) !!}
                            </a>
                        </div>
                        <div class="p-4">
                            <h3 class="truncate font-display text-sm font-semibold text-slate-900">{{ $barang->nama_barang }}</h3>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $barang->model_barang }}</p>
                            <p class="mt-2 text-xs font-medium text-slate-700">{{ $barang->status_barang }}</p>
                            <dl class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-xs">
                                <div class="flex justify-between"><dt class="text-slate-400">SN</dt><dd class="font-mono font-medium">{{ $barang->sn_barang }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-400">Pengguna</dt><dd>{{ $barang->pengguna ?: 'Belum ditugaskan' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-400">Tanggal</dt><dd class="font-mono tabular-nums">{{ $barang->tanggal?->format('Y-m-d') }}</dd></div>
                            </dl>
                        </div>
                    </div>
                    <div class="no-print flex items-center justify-between border-t border-slate-100 bg-slate-50/40 px-4 py-3 text-xs">
                        <a href="{{ route('barangs.show', $barang) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-medium text-slate-700 hover:bg-slate-50">Detail</a>
                        <div class="flex items-center gap-2">
                            @if (auth()->user()->canManageInventory())
                                <a href="{{ route('barangs.edit', $barang) }}" class="font-medium text-blue-700 hover:underline">Ubah</a>
                            @endif
                            @if (auth()->user()->canDeleteInventory())
                                <form method="POST" action="{{ route('barangs.destroy', $barang) }}" onsubmit="return confirm('Hapus barang ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-medium text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
