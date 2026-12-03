@extends('layouts.app')

@section('title', 'Tambah Barang — Inventa')
@section('page_title', 'Tambah Barang Inventaris')

@section('content')
    <div class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
        <div class="mb-5 border-b border-slate-100 pb-4">
            <h2 class="font-display text-base font-semibold text-slate-900">Catat Barang Baru</h2>
            <p class="mt-0.5 text-xs text-slate-500">Isi seluruh atribut barang. Nomor seri (SN) wajib diisi manual dan tidak boleh sama dengan barang lain.</p>
        </div>

        <form method="POST" action="{{ route('barangs.store') }}" enctype="multipart/form-data">
            @include('barangs._form')
        </form>
    </div>
@endsection
