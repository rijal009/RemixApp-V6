@extends('layouts.app')

@section('title', 'Backup, Restore & Format Database — InventaApp')
@section('page_title', 'Backup, Restore & Format')
@section('page_subtitle', 'Pemeliharaan database inventaris')

@section('content')
    {{-- Status Ringkas --}}
    <section class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-sm border border-slate-200 border-t-[3px] border-t-[#3C8DBC] bg-white px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Data Barang Aktif</p>
            <p class="mt-1 font-display text-2xl font-bold text-slate-900 tabular-nums">{{ $barangCount }} unit</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Tersimpan di tabel barang</p>
        </div>

        <div class="rounded-sm border border-slate-200 border-t-[3px] border-t-[#00A65A] bg-white px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Log Riwayat Perubahan</p>
            <p class="mt-1 font-display text-2xl font-bold text-slate-900 tabular-nums">{{ $historyCount }} log</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Ikut dicadangkan ke dalam file JSON</p>
        </div>

        <div class="rounded-sm border border-slate-200 border-t-[3px] border-t-[#DD4B39] bg-white px-5 py-4">
            <p class="text-xs font-medium text-slate-500">Perlindungan Akun</p>
            <p class="mt-1 font-display text-lg font-bold text-slate-900">Akun &amp; Level Aman</p>
            <p class="mt-0.5 text-[11px] text-slate-500">Format database tidak menghapus akun login</p>
        </div>
    </section>

    <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- 1. Backup Database --}}
        <section class="flex flex-col justify-between rounded-sm border border-slate-200 border-t-[3px] border-t-[#00A65A] bg-white lg:col-span-5">
            <div>
                <div class="border-b border-slate-100 px-5 py-3.5">
                    <h2 class="font-display text-base font-medium text-slate-900">1. Backup Database</h2>
                </div>
                <div class="space-y-3 p-5 text-xs text-slate-600">
                    <p class="leading-relaxed">
                        Unduh salinan lengkap data inventaris barang beserta log riwayat perubahan ke dalam satu file <strong>.json</strong>.
                    </p>
                    <ul class="space-y-1.5 rounded border border-slate-200 bg-slate-50 p-3.5 text-[11px] text-slate-700">
                        <li>• Mencakup {{ $barangCount }} data barang &amp; kode QR</li>
                        <li>• Mencakup {{ $historyCount }} catatan riwayat perubahan</li>
                        <li>• Kompatibel lintas lingkungan InventaApp</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                <a href="{{ route('database.backup') }}"
                   class="inline-flex w-full items-center justify-center rounded bg-[#00A65A] px-4 py-2.5 text-xs font-medium text-white transition-colors hover:bg-[#009551]">
                    Unduh Backup Database (.json)
                </a>
            </div>
        </section>

        {{-- 2. Restore Database --}}
        <section class="rounded-sm border border-slate-200 border-t-[3px] border-t-[#3C8DBC] bg-white lg:col-span-7">
            <div class="border-b border-slate-100 px-5 py-3.5">
                <h2 class="font-display text-base font-medium text-slate-900">2. Restore Database</h2>
            </div>
            <form method="POST" action="{{ route('database.restore') }}" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4 p-5 text-xs">
                    <div>
                        <label for="backup_file" class="mb-1.5 block font-semibold text-slate-700">Pilih File Backup (.json)</label>
                        <input id="backup_file" type="file" name="backup_file" accept=".json,application/json" required
                               class="block w-full rounded border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                    </div>

                    <div class="space-y-2">
                        <p class="font-semibold text-slate-700">Mode Pemulihan:</p>
                        <label class="flex items-start gap-2.5 rounded border border-slate-200 p-2.5">
                            <input type="radio" name="mode" value="merge" checked class="mt-0.5">
                            <span>
                                <strong class="block text-slate-900">Gabung Data (Aman)</strong>
                                <span class="text-[11px] text-slate-500">Tambahkan data baru tanpa menghapus data saat ini. SN duplikat otomatis dilewati.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 rounded border border-amber-200 p-2.5">
                            <input type="radio" name="mode" value="replace" class="mt-0.5">
                            <span>
                                <strong class="block text-red-700">Reset &amp; Pulihkan (Ganti Semua Data)</strong>
                                <span class="text-[11px] text-slate-500">Hapus seluruh data barang &amp; riwayat lama lalu pulihkan sesuai isi file backup.</span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label for="confirm_text" class="mb-1 block text-[11px] font-semibold text-slate-700">
                            Jika memilih <em>Reset &amp; Pulihkan</em>, ketik <span class="font-mono text-red-700">RESTORE</span>:
                        </label>
                        <input id="confirm_text" type="text" name="confirm_text" placeholder="RESTORE"
                               class="w-full rounded border border-slate-300 px-3 py-2 font-mono text-xs text-slate-900">
                    </div>
                </div>

                <div class="border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                    <button type="submit"
                            class="inline-flex w-full items-center justify-center rounded bg-[#3C8DBC] px-4 py-2.5 text-xs font-medium text-white transition-colors hover:bg-[#357CA5]">
                        Jalankan Restore Database
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- 3. Format Database --}}
    <section class="rounded-sm border border-red-200 border-t-[3px] border-t-[#DD4B39] bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-red-100 px-5 py-3.5">
            <h2 class="font-display text-base font-medium text-red-900">3. Format Database (Reset Data Inventaris)</h2>
            <span class="rounded-xs bg-red-100 px-2 py-0.5 text-[10px] font-bold tracking-wide text-red-800 uppercase">Zona Berbahaya</span>
        </div>

        <form method="POST" action="{{ route('database.format') }}" class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12 lg:items-end">
            @csrf
            <div class="space-y-2 text-xs text-slate-600 lg:col-span-7">
                <p class="leading-relaxed">
                    Menghapus <strong>seluruh {{ $barangCount }} data barang</strong> dan <strong>{{ $historyCount }} riwayat perubahan</strong> secara permanen.
                </p>
                <p class="text-[11px] font-medium text-slate-700">
                    Akun pengguna dan level hak akses Administrator/Operator/Viewer tidak ikut terhapus.
                </p>
                <a href="{{ route('database.backup') }}" class="inline-block rounded border border-slate-300 bg-white px-3 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50">
                    Unduh Backup Sebelum Format
                </a>
            </div>

            <div class="space-y-3 rounded border border-red-200 bg-red-50/60 p-4 lg:col-span-5">
                <div>
                    <label for="confirm_format" class="block text-[11px] font-semibold text-red-900">
                        Ketik <span class="font-mono">FORMAT</span> untuk konfirmasi penghapusan permanen:
                    </label>
                    <input id="confirm_format" type="text" name="confirm_format" placeholder="FORMAT" required
                           class="mt-1.5 w-full rounded border border-red-300 bg-white px-3 py-2 font-mono text-xs text-slate-900">
                </div>
                <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded bg-[#DD4B39] px-4 py-2.5 text-xs font-medium text-white transition-colors hover:bg-[#C64333]">
                    Format Database Sekarang
                </button>
            </div>
        </form>
    </section>
@endsection
