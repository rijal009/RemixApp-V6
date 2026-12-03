@extends('layouts.app')

@section('title', 'Ubah ' . $barang->nama_barang . ' — Inventa')
@section('page_title', 'Ubah Data Barang')

@section('content')
    <div class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="font-display text-base font-semibold text-slate-900">Perbarui Data: {{ $barang->nama_barang }}</h2>
            <p class="mt-0.5 text-xs text-slate-500">Perubahan pada Pengguna atau Status Barang akan otomatis dicatat dalam riwayat perubahan.</p>
        </div>

        <form method="POST" action="{{ route('barangs.update', $barang) }}" enctype="multipart/form-data">
            @include('barangs._form', ['barang' => $barang])
        </form>
    </div>
@endsection
