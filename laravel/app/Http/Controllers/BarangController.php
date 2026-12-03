<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarangRequest;
use App\Http\Requests\UpdateBarangRequest;
use App\Models\Barang;
use App\Models\BarangHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $query = $this->buildFilteredQuery($request);

        $sort = $request->string('sort', 'tanggal-desc')->toString();
        match ($sort) {
            'tanggal-asc' => $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc'),
            'nama-asc' => $query->orderBy('nama_barang', 'asc'),
            'nama-desc' => $query->orderBy('nama_barang', 'desc'),
            'model-asc' => $query->orderBy('model_barang', 'asc'),
            'model-desc' => $query->orderBy('model_barang', 'desc'),
            'status' => $query->orderBy('status_barang', 'asc'),
            default => $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc'),
        };

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $barangs = $query->paginate($perPage)->withQueryString();

        $rawCounts = Barang::query()
            ->select('status_barang', DB::raw('COUNT(*) as total'))
            ->groupBy('status_barang')
            ->pluck('total', 'status_barang');

        $statusCounts = ['Semua' => (int) $rawCounts->sum()];
        foreach (Barang::STATUSES as $st) {
            $statusCounts[$st] = (int) ($rawCounts[$st] ?? 0);
        }

        return view('barangs.index', [
            'barangs' => $barangs,
            'statusCounts' => $statusCounts,
            'statuses' => Barang::STATUSES,
            'viewMode' => $request->string('view', 'table')->toString(),
        ]);
    }

    public function history(Request $request): View
    {
        $query = BarangHistory::query()->with('barang');

        if ($barangId = $request->integer('barang_id')) {
            $query->where('barang_id', $barangId);
        }

        if ($aksi = trim((string) $request->query('aksi', ''))) {
            $query->where('aksi', $aksi);
        }

        if ($q = trim((string) $request->query('q', ''))) {
            $like = '%' . $q . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('diubah_oleh', 'like', $like)
                    ->orWhere('pengguna_sebelum', 'like', $like)
                    ->orWhere('pengguna_sesudah', 'like', $like)
                    ->orWhere('status_sebelum', 'like', $like)
                    ->orWhere('status_sesudah', 'like', $like)
                    ->orWhereHas('barang', function (Builder $b) use ($like) {
                        $b->where('nama_barang', 'like', $like)
                            ->orWhere('sn_barang', 'like', $like)
                            ->orWhere('model_barang', 'like', $like);
                    });
            });
        }

        $histories = $query
            ->orderByDesc('tanggal_perubahan')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => BarangHistory::query()->count(),
            'created' => BarangHistory::query()->where('aksi', 'Dibuat')->count(),
            'updated' => BarangHistory::query()->where('aksi', 'Perubahan Data')->count(),
            'status' => BarangHistory::query()->where('aksi', 'Status Diubah')->count(),
        ];

        $barangsList = Barang::query()
            ->orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'sn_barang']);

        return view('barangs.history', [
            'histories' => $histories,
            'summary' => $summary,
            'barangsList' => $barangsList,
        ]);
    }

    public function create(): View
    {
        return view('barangs.create', [
            'statuses' => Barang::STATUSES,
        ]);
    }

    public function store(StoreBarangRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $gambarPath = null;
        if ($request->hasFile('gambar')) {
            $gambarPath = $request->file('gambar')->store('barangs', 'public');
        }

        $qrPayload = ! empty($validated['qrcode'])
            ? $validated['qrcode']
            : sprintf('INVENTA|%s|%s', $validated['sn_barang'], $validated['nama_barang']);

        $barang = DB::transaction(function () use ($user, $validated, $gambarPath, $qrPayload) {
            $item = Barang::create([
                'user_id' => $user->id,
                'nama_barang' => $validated['nama_barang'],
                'model_barang' => $validated['model_barang'],
                'sn_barang' => $validated['sn_barang'],
                'pengguna' => $validated['pengguna'] ?? null,
                'gambar' => $gambarPath,
                'qrcode' => $qrPayload,
                'tanggal' => $validated['tanggal'],
                'status_barang' => $validated['status_barang'],
            ]);

            BarangHistory::create([
                'barang_id' => $item->id,
                'user_id' => $user->id,
                'diubah_oleh' => $user->name ?? $user->email,
                'aksi' => 'Dibuat',
                'pengguna_sebelum' => null,
                'pengguna_sesudah' => $item->pengguna,
                'status_sebelum' => null,
                'status_sesudah' => $item->status_barang,
                'tanggal_perubahan' => now(),
                'catatan' => 'Barang didaftarkan ke inventaris',
            ]);

            return $item;
        });

        return redirect()
            ->route('barangs.show', $barang)
            ->with('success', 'Barang berhasil ditambahkan ke daftar inventaris.');
    }

    public function show(Request $request, Barang $barang): View
    {
        $this->authorizeOwner($request, $barang);

        $barang->load(['histories' => fn ($q) => $q->orderByDesc('tanggal_perubahan')]);

        return view('barangs.show', [
            'barang' => $barang,
            'statuses' => Barang::STATUSES,
        ]);
    }

    public function edit(Request $request, Barang $barang): View
    {
        $this->authorizeOwner($request, $barang);

        return view('barangs.edit', [
            'barang' => $barang,
            'statuses' => Barang::STATUSES,
        ]);
    }

    public function update(UpdateBarangRequest $request, Barang $barang): RedirectResponse
    {
        $this->authorizeOwner($request, $barang);
        $user = $request->user();
        $validated = $request->validated();

        $gambarPath = $barang->gambar;
        if ($request->hasFile('gambar')) {
            if ($barang->gambar && Storage::disk('public')->exists($barang->gambar)) {
                Storage::disk('public')->delete($barang->gambar);
            }
            $gambarPath = $request->file('gambar')->store('barangs', 'public');
        }

        $qrPayload = ! empty($validated['qrcode'])
            ? $validated['qrcode']
            : sprintf('INVENTA|%s|%s', $validated['sn_barang'], $validated['nama_barang']);

        DB::transaction(function () use ($user, $barang, $validated, $gambarPath, $qrPayload) {
            $oldPengguna = $barang->pengguna;
            $oldStatus = $barang->status_barang;

            $barang->update([
                'nama_barang' => $validated['nama_barang'],
                'model_barang' => $validated['model_barang'],
                'sn_barang' => $validated['sn_barang'],
                'pengguna' => $validated['pengguna'] ?? null,
                'gambar' => $gambarPath,
                'qrcode' => $qrPayload,
                'tanggal' => $validated['tanggal'],
                'status_barang' => $validated['status_barang'],
            ]);

            $penggunaChanged = ($oldPengguna ?? '') !== ($barang->pengguna ?? '');
            $statusChanged = $oldStatus !== $barang->status_barang;

            // Catat riwayat setiap kali 'pengguna' atau 'status_barang' berubah
            if ($penggunaChanged || $statusChanged) {
                BarangHistory::create([
                    'barang_id' => $barang->id,
                    'user_id' => $user->id,
                    'diubah_oleh' => $user->name ?? $user->email,
                    'aksi' => 'Perubahan Data',
                    'pengguna_sebelum' => $oldPengguna,
                    'pengguna_sesudah' => $barang->pengguna,
                    'status_sebelum' => $oldStatus,
                    'status_sesudah' => $barang->status_barang,
                    'tanggal_perubahan' => now(),
                ]);
            }
        });

        return redirect()
            ->route('barangs.show', $barang)
            ->with('success', 'Data barang berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Barang $barang): RedirectResponse
    {
        $this->authorizeOwner($request, $barang);

        $validated = $request->validate([
            'status_barang' => ['required', Rule::in(Barang::STATUSES)],
            'pengguna' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $barang, $validated) {
            $oldPengguna = $barang->pengguna;
            $oldStatus = $barang->status_barang;

            $nextPengguna = array_key_exists('pengguna', $validated)
                ? (trim((string) $validated['pengguna']) ?: null)
                : $oldPengguna;

            $barang->update([
                'status_barang' => $validated['status_barang'],
                'pengguna' => $nextPengguna,
            ]);

            if ($oldStatus !== $barang->status_barang || ($oldPengguna ?? '') !== ($nextPengguna ?? '')) {
                BarangHistory::create([
                    'barang_id' => $barang->id,
                    'user_id' => $user->id,
                    'diubah_oleh' => $user->name ?? $user->email,
                    'aksi' => 'Status Diubah',
                    'pengguna_sebelum' => $oldPengguna,
                    'pengguna_sesudah' => $nextPengguna,
                    'status_sebelum' => $oldStatus,
                    'status_sesudah' => $barang->status_barang,
                    'tanggal_perubahan' => now(),
                ]);
            }
        });

        return back()->with('success', 'Status barang diperbarui dan dicatat di riwayat.');
    }

    public function destroy(Request $request, Barang $barang): RedirectResponse
    {
        $this->authorizeOwner($request, $barang);

        if ($barang->gambar && Storage::disk('public')->exists($barang->gambar)) {
            Storage::disk('public')->delete($barang->gambar);
        }

        $barang->delete();

        return redirect()
            ->route('barangs.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    public function checkSn(Request $request): JsonResponse
    {
        $sn = trim((string) $request->query('sn', ''));
        $ignoreId = $request->integer('ignore_id');

        if ($sn === '') {
            return response()->json(['duplicate' => false]);
        }

        $query = Barang::query()
            ->whereRaw('LOWER(sn_barang) = ?', [mb_strtolower($sn)]);

        if ($ignoreId > 0) {
            $query->where('id', '!=', $ignoreId);
        }

        $existing = $query->first(['id', 'nama_barang', 'sn_barang']);

        return response()->json([
            'duplicate' => $existing !== null,
            'existing_nama' => $existing?->nama_barang,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $items = $this->buildFilteredQuery($request)
            ->orderByDesc('tanggal')
            ->get();

        $filename = 'inventaris-barang-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nama Barang',
                'Model Barang',
                'SN Barang',
                'Pengguna',
                'Gambar',
                'QR Code',
                'Tanggal',
                'Status Barang',
            ]);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->nama_barang,
                    $item->model_barang,
                    $item->sn_barang,
                    $item->pengguna ?? '',
                    $item->gambar ? asset('storage/' . $item->gambar) : '',
                    $item->qrcode,
                    $item->tanggal?->format('Y-m-d') ?? '',
                    $item->status_barang,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = Barang::query();

        if ($q = trim((string) $request->query('q', ''))) {
            $like = '%' . $q . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('nama_barang', 'like', $like)
                    ->orWhere('model_barang', 'like', $like)
                    ->orWhere('sn_barang', 'like', $like)
                    ->orWhere('pengguna', 'like', $like)
                    ->orWhere('status_barang', 'like', $like);
            });
        }

        if ($statusTab = trim((string) $request->query('status', ''))) {
            if ($statusTab !== 'Semua' && in_array($statusTab, Barang::STATUSES, true)) {
                $query->where('status_barang', $statusTab);
            }
        }

        $advNama = trim((string) $request->query('nama_barang', ''));
        $advModel = trim((string) $request->query('model_barang', ''));
        $advSn = trim((string) $request->query('sn_barang', ''));
        $advPengguna = trim((string) $request->query('pengguna', ''));
        $advStatus = trim((string) $request->query('status_barang', ''));
        $matchMode = $request->query('match', 'all') === 'any' ? 'any' : 'all';

        $criteria = array_filter([
            'nama_barang' => $advNama,
            'model_barang' => $advModel,
            'sn_barang' => $advSn,
            'pengguna' => $advPengguna,
            'status_barang' => in_array($advStatus, Barang::STATUSES, true) ? $advStatus : '',
        ]);

        if (! empty($criteria)) {
            $query->where(function (Builder $sub) use ($criteria, $matchMode) {
                foreach ($criteria as $column => $val) {
                    $method = $matchMode === 'any' ? 'orWhere' : 'where';
                    if ($column === 'status_barang') {
                        $sub->{$method}($column, '=', $val);
                    } else {
                        $sub->{$method}($column, 'like', '%' . $val . '%');
                    }
                }
            });
        }

        return $query;
    }

    private function authorizeOwner(Request $request, Barang $barang): void
    {
        $user = $request->user();
        abort_unless($user && ($user->canManageInventory() || $barang->user_id === $user->id || $user->isViewer()), 403);
    }
}
