@extends('layouts.app')

@section('title', 'Riwayat Perubahan — Inventa')
@section('page_title', 'Riwayat Perubahan')

@section('content')
    {{-- Ringkasan Audit Perubahan --}}
    <section class="mb-6 grid grid-cols-2 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white sm:grid-cols-4 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Total Catatan</p>
            <p class="mt-1 font-display text-2xl font-bold text-slate-900 tabular-nums">{{ $summary['total'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Seluruh log audit aset</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Perubahan Data</p>
            <p class="mt-1 font-display text-2xl font-bold text-blue-700 tabular-nums">{{ $summary['updated'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Mutasi pengguna &amp; aset</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Status Diubah</p>
            <p class="mt-1 font-display text-2xl font-bold text-amber-700 tabular-nums">{{ $summary['status'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Pembaruan kondisi aset</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Pencatatan Awal</p>
            <p class="mt-1 font-display text-2xl font-bold text-emerald-700 tabular-nums">{{ $summary['created'] }}</p>
            <p class="mt-0.5 text-[11px] text-slate-400">Registrasi barang baru</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-base font-semibold text-slate-900">Log Riwayat Perubahan Aset</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Catatan otomatis setiap kali barang didaftarkan, dialihkan penggunanya, atau diperbarui statusnya.
                </p>
            </div>
            <a href="{{ route('barangs.index') }}"
               class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                Lihat Daftar Inventaris
            </a>
        </div>

        <form method="GET" action="{{ route('barangs.history') }}" class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/50 px-5 py-3.5 lg:flex-row lg:items-center">
            <input type="search" name="q" value="{{ request('q') }}"
                   placeholder="Cari barang, SN, pengguna, petugas..."
                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-900 lg:max-w-xs">

            <select name="barang_id" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 lg:w-64">
                <option value="">Semua Barang</option>
                @foreach ($barangsList as $b)
                    <option value="{{ $b->id }}" @selected((int) request('barang_id') === $b->id)>
                        {{ $b->nama_barang }} ({{ $b->sn_barang }})
                    </option>
                @endforeach
            </select>

            <select name="aksi" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                <option value="">Semua Jenis Perubahan</option>
                <option value="Dibuat" @selected(request('aksi') === 'Dibuat')>Dibuat</option>
                <option value="Perubahan Data" @selected(request('aksi') === 'Perubahan Data')>Perubahan Data</option>
                <option value="Status Diubah" @selected(request('aksi') === 'Status Diubah')>Status Diubah</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-medium text-white hover:bg-slate-800 whitespace-nowrap">
                    Terapkan
                </button>
                @if (request()->hasAny(['q', 'barang_id', 'aksi']))
                    <a href="{{ route('barangs.history') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 whitespace-nowrap">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                <tr class="border-b border-slate-200 bg-slate-50/80 font-semibold text-slate-600">
                    <th class="px-5 py-3 whitespace-nowrap">Waktu</th>
                    <th class="px-4 py-3 whitespace-nowrap">Barang &amp; SN</th>
                    <th class="px-4 py-3 whitespace-nowrap">Jenis Perubahan</th>
                    <th class="px-4 py-3">Rincian Perubahan</th>
                    <th class="px-4 py-3 whitespace-nowrap">Petugas</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">Aksi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($histories as $history)
                    <tr class="hover:bg-slate-50/80">
                        <td class="px-5 py-3.5 font-mono text-slate-700 whitespace-nowrap tabular-nums">
                            {{ $history->tanggal_perubahan?->format('Y-m-d H:i') }}
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($history->barang)
                                <a href="{{ route('barangs.show', $history->barang) }}" class="font-semibold text-slate-900 hover:text-blue-700">
                                    {{ $history->barang->nama_barang }}
                                </a>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $history->barang->sn_barang }}</p>
                            @else
                                <span class="text-slate-400">Barang terhapus</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
                            {{ $history->aksi }}
                        </td>
                        <td class="px-4 py-3.5 text-slate-600 space-y-1">
                            <p>
                                <span class="text-slate-400">Pengguna:</span>
                                {{ $history->pengguna_sebelum ?: '—' }} → <strong class="text-slate-900">{{ $history->pengguna_sesudah ?: '—' }}</strong>
                            </p>
                            <p>
                                <span class="text-slate-400">Status:</span>
                                {{ $history->status_sebelum ?: '—' }} → <strong class="text-slate-900">{{ $history->status_sesudah }}</strong>
                            </p>
                        </td>
                        <td class="px-4 py-3.5 font-medium text-slate-800 whitespace-nowrap">
                            {{ $history->diubah_oleh }}
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            @if ($history->barang)
                                <a href="{{ route('barangs.show', $history->barang) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50">
                                    Detail
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                            Belum ada catatan riwayat perubahan yang sesuai.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="border-t border-slate-200 bg-slate-50/60 px-5 py-3">
                {{ $histories->links() }}
            </div>
        @endif
    </section>
@endsection
