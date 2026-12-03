@extends('layouts.app')

@section('title', 'Dashboard — InventaApp')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Ringkasan Inventaris')

@section('content')
    {{-- 4 Core AdminLTE KPI Tiles --}}
    <section class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Tile 1: Total Barang --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-sm bg-[#00A65A] text-white shadow-xs">
            <div class="relative z-10 px-4 pt-4 pb-6">
                <p class="font-display text-3xl font-bold tabular-nums leading-none">{{ $metrics['total'] }}</p>
                <p class="mt-2 text-xs font-medium text-white/95">Total Barang</p>
            </div>
            <svg viewBox="0 0 24 24" fill="currentColor" class="pointer-events-none absolute top-3 right-3 h-14 w-14 text-black/15" aria-hidden="true">
                <path d="M4 13h4v7H4v-7Zm6-6h4v13h-4V7Zm6-4h4v17h-4V3Z"/>
            </svg>
            <a href="{{ route('barangs.index') }}" class="relative z-10 flex items-center justify-center gap-1.5 bg-black/15 px-3 py-1.5 text-[11px] font-medium text-white/95 transition-colors hover:bg-black/25">
                <span>Lihat detail</span>
                <span>→</span>
            </a>
        </div>

        {{-- Tile 2: Barang Tersedia --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-sm bg-[#00C0EF] text-white shadow-xs">
            <div class="relative z-10 px-4 pt-4 pb-6">
                <p class="font-display text-3xl font-bold tabular-nums leading-none">{{ $metrics['tersedia'] }}</p>
                <p class="mt-2 text-xs font-medium text-white/95">Barang Tersedia</p>
            </div>
            <svg viewBox="0 0 24 24" fill="currentColor" class="pointer-events-none absolute top-3 right-3 h-14 w-14 text-black/15" aria-hidden="true">
                <path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2Z"/>
            </svg>
            <a href="{{ route('barangs.index', ['status' => 'Tersedia']) }}" class="relative z-10 flex items-center justify-center gap-1.5 bg-black/15 px-3 py-1.5 text-[11px] font-medium text-white/95 transition-colors hover:bg-black/25">
                <span>Lihat detail</span>
                <span>→</span>
            </a>
        </div>

        {{-- Tile 3: Sedang Digunakan --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-sm bg-[#3C8DBC] text-white shadow-xs">
            <div class="relative z-10 px-4 pt-4 pb-6">
                <p class="font-display text-3xl font-bold tabular-nums leading-none">{{ $metrics['digunakan'] }}</p>
                <p class="mt-2 text-xs font-medium text-white/95">Sedang Digunakan</p>
            </div>
            <svg viewBox="0 0 24 24" fill="currentColor" class="pointer-events-none absolute top-3 right-3 h-14 w-14 text-black/15" aria-hidden="true">
                <path d="M20 4H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h6v2H8v2h8v-2h-2v-2h6c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2Z"/>
            </svg>
            <a href="{{ route('barangs.index', ['status' => 'Digunakan']) }}" class="relative z-10 flex items-center justify-center gap-1.5 bg-black/15 px-3 py-1.5 text-[11px] font-medium text-white/95 transition-colors hover:bg-black/25">
                <span>Lihat detail</span>
                <span>→</span>
            </a>
        </div>

        {{-- Tile 4: Perlu Perhatian --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-sm bg-[#DD4B39] text-white shadow-xs">
            <div class="relative z-10 px-4 pt-4 pb-6">
                <p class="font-display text-3xl font-bold tabular-nums leading-none">{{ $metrics['bermasalah'] }}</p>
                <p class="mt-2 text-xs font-medium text-white/95">Perlu Perhatian</p>
            </div>
            <svg viewBox="0 0 24 24" fill="currentColor" class="pointer-events-none absolute top-3 right-3 h-14 w-14 text-black/15" aria-hidden="true">
                <path d="M12 2 1 21h22L12 2Zm1 14h-2v-2h2v2Zm0-4h-2V8h2v4Z"/>
            </svg>
            <a href="{{ route('barangs.index', ['status' => 'Perbaikan']) }}" class="relative z-10 flex items-center justify-center gap-1.5 bg-black/15 px-3 py-1.5 text-[11px] font-medium text-white/95 transition-colors hover:bg-black/25">
                <span>Lihat detail</span>
                <span>→</span>
            </a>
        </div>
    </section>

    {{-- Barang Terbaru --}}
    <section class="rounded-sm border border-slate-200 border-t-[3px] border-t-[#3C8DBC] bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <h2 class="font-display text-base font-medium text-slate-900">Barang Terbaru</h2>
            <a href="{{ route('barangs.index') }}" class="rounded border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">
                Lihat Semua
            </a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($recentItems as $item)
                <a href="{{ route('barangs.show', $item) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-slate-50/70">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-slate-900">{{ $item->nama_barang }}</p>
                        <p class="truncate text-[11px] text-slate-500">
                            {{ $item->model_barang }} · <span class="font-mono">{{ $item->sn_barang }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="hidden font-mono text-[11px] text-slate-500 sm:inline">{{ $item->tanggal?->format('Y-m-d') }}</span>
                        <span class="text-xs font-medium text-slate-700">{{ $item->status_barang }}</span>
                    </div>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-xs text-slate-400">Belum ada data inventaris.</p>
            @endforelse
        </div>
    </section>
@endsection
