@extends('layouts.app')

@section('title', $barang->nama_barang . ' — Detail & Label QR')
@section('page_title', 'Detail Barang & Label QR')

@section('content')
    <div class="mb-4 no-print">
        <a href="{{ route('barangs.index') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">
            ← Kembali ke Daftar Inventaris
        </a>
    </div>

    <section class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="font-display text-lg font-bold text-slate-900">{{ $barang->nama_barang }}</h2>
                <p class="text-sm text-slate-500">{{ $barang->model_barang }}</p>
            </div>
            @if (auth()->user()->canManageInventory())
                <a href="{{ route('barangs.edit', $barang) }}" class="no-print rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Ubah Data
                </a>
            @endif
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
            @if ($barang->gambar)
                <img src="{{ asset('storage/' . $barang->gambar) }}" alt="{{ $barang->nama_barang }}" class="h-24 w-24 rounded-md border border-slate-200 bg-white object-cover">
            @endif
            <div class="rounded-lg border border-slate-200 bg-white p-2">
                {!! QrCode::size(88)->generate($barang->qrcode) !!}
            </div>
        </div>

        <dl class="mt-5 divide-y divide-slate-100 text-sm">
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-500">SN Barang</dt>
                <dd class="font-mono font-semibold text-slate-900">{{ $barang->sn_barang }}</dd>
            </div>
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-500">Pengguna</dt>
                <dd class="font-medium text-slate-900">{{ $barang->pengguna ?: 'Belum ditugaskan' }}</dd>
            </div>
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-500">Tanggal</dt>
                <dd class="font-mono text-slate-700 tabular-nums">{{ $barang->tanggal?->format('Y-m-d') }}</dd>
            </div>
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-500">Status Barang</dt>
                <dd class="font-semibold text-slate-900">{{ $barang->status_barang }}</dd>
            </div>
        </dl>

        <button type="button" onclick="window.print()" class="no-print mt-5 w-full rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">
            Cetak Label QR Barang
        </button>
    </section>
@endsection
