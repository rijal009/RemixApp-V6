@csrf
@if(isset($barang))
    @method('PUT')
@endif

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="nama_barang" class="mb-1 block text-xs font-semibold text-slate-700">Nama Barang *</label>
        <input id="nama_barang" name="nama_barang" type="text" required
               value="{{ old('nama_barang', $barang->nama_barang ?? '') }}"
               placeholder="Contoh: Laptop Workstation"
               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
    </div>

    <div>
        <label for="model_barang" class="mb-1 block text-xs font-semibold text-slate-700">Model Barang *</label>
        <input id="model_barang" name="model_barang" type="text" required
               value="{{ old('model_barang', $barang->model_barang ?? '') }}"
               placeholder="Contoh: ThinkPad P16 Gen 2"
               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
    </div>

    {{-- SN Barang WAJIB input manual (tanpa generator otomatis/acak) + Peringatan Duplikat --}}
    <div class="sm:col-span-2">
        <label for="sn_barang" class="mb-1 block text-xs font-semibold text-slate-700">
            SN Barang (Serial Number — Input Manual &amp; Tidak Boleh Dobel) *
        </label>
        <input id="sn_barang" name="sn_barang" type="text" required autocomplete="off"
               value="{{ old('sn_barang', $barang->sn_barang ?? '') }}"
               placeholder="Ketik manual nomor seri perangkat (contoh: SN-2026-00142)"
               class="w-full rounded-lg border border-slate-200 px-3 py-2 font-mono text-sm focus:border-blue-600 focus:outline-none">
        <p id="sn-duplicate-warning" class="mt-1.5 hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></p>
        @error('sn_barang')
            <p class="mt-1.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="pengguna" class="mb-1 block text-xs font-semibold text-slate-700">Pengguna / Penanggung Jawab</label>
        <input id="pengguna" name="pengguna" type="text"
               value="{{ old('pengguna', $barang->pengguna ?? '') }}"
               placeholder="Nama pengguna atau divisi"
               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
    </div>

    <div>
        <label for="status_barang" class="mb-1 block text-xs font-semibold text-slate-700">Status Barang *</label>
        <select id="status_barang" name="status_barang" required
                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none">
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(old('status_barang', $barang->status_barang ?? 'Tersedia') === $st)>
                    {{ $st }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="tanggal" class="mb-1 block text-xs font-semibold text-slate-700">Tanggal *</label>
        <input id="tanggal" name="tanggal" type="date" required
               value="{{ old('tanggal', isset($barang) ? $barang->tanggal?->format('Y-m-d') : now()->format('Y-m-d')) }}"
               class="w-full rounded-lg border border-slate-200 px-3 py-2 font-mono text-sm focus:border-blue-600 focus:outline-none">
    </div>

    <div>
        <label for="gambar" class="mb-1 block text-xs font-semibold text-slate-700">Gambar Barang (JPG/PNG/WebP)</label>
        <input id="gambar" name="gambar" type="file" accept="image/*"
               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs">
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-2.5">
    <a href="{{ route('barangs.index') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
        Batal
    </a>
    <button id="submit-barang-btn" type="submit" class="rounded-lg bg-blue-700 px-5 py-2 text-xs font-medium text-white hover:bg-blue-800 disabled:opacity-50">
        {{ isset($barang) ? 'Simpan Perubahan' : 'Simpan Barang' }}
    </button>
</div>

@push('scripts')
<script>
    (function () {
        const snInput = document.getElementById('sn_barang');
        const warningEl = document.getElementById('sn-duplicate-warning');
        const submitBtn = document.getElementById('submit-barang-btn');
        const ignoreId = @json($barang->id ?? 0);
        let timer = null;

        if (!snInput || !warningEl) return;

        snInput.addEventListener('input', () => {
            clearTimeout(timer);
            const val = snInput.value.trim();
            if (!val) {
                warningEl.classList.add('hidden');
                warningEl.textContent = '';
                submitBtn.disabled = false;
                return;
            }
            timer = setTimeout(async () => {
                const url = `{{ route('barangs.checkSn') }}?sn=${encodeURIComponent(val)}&ignore_id=${ignoreId}`;
                const res = await fetch(url);
                const data = await res.json();
                if (data.duplicate) {
                    warningEl.textContent = `Peringatan: SN Barang "${val}" sudah terdaftar pada barang "${data.existing_nama}". Nomor seri tidak boleh didobelkan.`;
                    warningEl.classList.remove('hidden');
                    submitBtn.disabled = true;
                } else {
                    warningEl.classList.add('hidden');
                    warningEl.textContent = '';
                    submitBtn.disabled = false;
                }
            }, 250);
        });
    })();
</script>
@endpush
