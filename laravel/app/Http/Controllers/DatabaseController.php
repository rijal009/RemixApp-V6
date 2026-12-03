<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DatabaseController extends Controller
{
    public function index(): View
    {
        return view('database.index', [
            'barangCount' => Barang::query()->count(),
            'historyCount' => BarangHistory::query()->count(),
        ]);
    }

    public function backup(Request $request): Response
    {
        $items = Barang::query()->orderBy('id')->get();
        $histories = BarangHistory::query()->orderBy('id')->get();

        $payload = [
            'format' => 'inventa-backup-v1',
            'exportedAt' => now()->toIso8601String(),
            'exportedBy' => [
                'uid' => (string) $request->user()->id,
                'email' => $request->user()->email,
                'displayName' => $request->user()->name,
            ],
            'stats' => [
                'totalItems' => $items->count(),
                'totalHistory' => $histories->count(),
            ],
            'items' => $items->map(fn (Barang $item) => [
                'id' => (string) $item->id,
                'namaBarang' => $item->nama_barang,
                'modelBarang' => $item->model_barang,
                'snBarang' => $item->sn_barang,
                'pengguna' => $item->pengguna ?? '',
                'gambar' => $item->gambar ?? '',
                'qrcode' => $item->qrcode,
                'tanggal' => $item->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'statusBarang' => $item->status_barang,
            ])->values(),
            'history' => $histories->map(fn (BarangHistory $h) => [
                'id' => (string) $h->id,
                'itemId' => (string) $h->barang_id,
                'changedBy' => $h->diubah_oleh,
                'changedByEmail' => '',
                'tanggal' => $h->tanggal_perubahan?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'fieldChanged' => $h->aksi === 'dibuat' ? 'dibuat' : 'keduanya',
                'previousPengguna' => $h->pengguna_sebelum ?? '',
                'newPengguna' => $h->pengguna_sesudah ?? '',
                'previousStatus' => $h->status_sebelum ?? '',
                'newStatus' => $h->status_sesudah ?? 'Tersedia',
            ])->values(),
        ];

        $filename = 'inventa-backup-' . now()->format('Y-m-d-His') . '.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    public function restore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:10240'],
            'mode' => ['required', 'in:merge,replace'],
            'confirm_text' => ['nullable', 'string'],
        ], [
            'backup_file.required' => 'Silakan pilih file backup JSON terlebih dahulu.',
        ]);

        if ($validated['mode'] === 'replace' && strtoupper(trim((string) ($validated['confirm_text'] ?? ''))) !== 'RESTORE') {
            return back()->withErrors([
                'confirm_text' => 'Ketik kata RESTORE untuk mengonfirmasi mode Reset & Pulihkan.',
            ]);
        }

        $decoded = json_decode((string) file_get_contents($request->file('backup_file')->getRealPath()), true);
        if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
            return back()->withErrors([
                'backup_file' => 'Format file backup JSON tidak valid atau tidak memiliki daftar "items".',
            ]);
        }

        $restoredItems = 0;
        $restoredHistory = 0;
        $skippedDuplicates = 0;

        DB::transaction(function () use ($request, $decoded, $validated, &$restoredItems, &$restoredHistory, &$skippedDuplicates) {
            $existingSnSet = [];

            if ($validated['mode'] === 'replace') {
                BarangHistory::query()->delete();
                Barang::query()->delete();
            } else {
                $existingSnSet = Barang::query()
                    ->pluck('sn_barang')
                    ->map(fn ($sn) => strtolower(trim((string) $sn)))
                    ->flip()
                    ->all();
            }

            $historyByOldId = [];
            foreach (($decoded['history'] ?? []) as $h) {
                if (!is_array($h) || empty($h['itemId'])) {
                    continue;
                }
                $historyByOldId[(string) $h['itemId']][] = $h;
            }

            foreach ($decoded['items'] as $rawItem) {
                if (!is_array($rawItem)) {
                    continue;
                }

                $nama = trim((string) ($rawItem['namaBarang'] ?? $rawItem['nama_barang'] ?? ''));
                $model = trim((string) ($rawItem['modelBarang'] ?? $rawItem['model_barang'] ?? ''));
                $sn = trim((string) ($rawItem['snBarang'] ?? $rawItem['sn_barang'] ?? ''));
                if ($nama === '' || $model === '' || $sn === '') {
                    continue;
                }

                $snKey = strtolower($sn);
                if (isset($existingSnSet[$snKey])) {
                    $skippedDuplicates++;
                    continue;
                }
                $existingSnSet[$snKey] = true;

                $status = (string) ($rawItem['statusBarang'] ?? $rawItem['status_barang'] ?? 'Tersedia');
                if (!in_array($status, Barang::STATUSES, true)) {
                    $status = 'Tersedia';
                }

                $barang = Barang::create([
                    'user_id' => $request->user()->id,
                    'nama_barang' => mb_substr($nama, 0, 120),
                    'model_barang' => mb_substr($model, 0, 120),
                    'sn_barang' => mb_substr($sn, 0, 80),
                    'pengguna' => mb_substr(trim((string) ($rawItem['pengguna'] ?? '')), 0, 120),
                    'gambar' => (string) ($rawItem['gambar'] ?? ''),
                    'qrcode' => mb_substr(trim((string) ($rawItem['qrcode'] ?? "INV-{$sn}")), 0, 200),
                    'tanggal' => (string) ($rawItem['tanggal'] ?? now()->format('Y-m-d')),
                    'status_barang' => $status,
                ]);
                $restoredItems++;

                $oldId = isset($rawItem['id']) ? (string) $rawItem['id'] : null;
                $linked = $oldId !== null ? ($historyByOldId[$oldId] ?? []) : [];

                if (count($linked) > 0) {
                    foreach ($linked as $h) {
                        BarangHistory::create([
                            'barang_id' => $barang->id,
                            'user_id' => $request->user()->id,
                            'diubah_oleh' => mb_substr(trim((string) ($h['changedBy'] ?? 'Backup Restore')), 0, 160),
                            'aksi' => (string) ($h['fieldChanged'] ?? 'dibuat') === 'dibuat' ? 'dibuat' : 'diubah',
                            'pengguna_sebelum' => (string) ($h['previousPengguna'] ?? ''),
                            'pengguna_sesudah' => (string) ($h['newPengguna'] ?? ''),
                            'status_sebelum' => (string) ($h['previousStatus'] ?? ''),
                            'status_sesudah' => (string) ($h['newStatus'] ?? $status),
                            'tanggal_perubahan' => $h['tanggal'] ?? now(),
                            'catatan' => 'Dipulihkan dari file backup',
                        ]);
                        $restoredHistory++;
                    }
                } else {
                    BarangHistory::create([
                        'barang_id' => $barang->id,
                        'user_id' => $request->user()->id,
                        'diubah_oleh' => $request->user()->name,
                        'aksi' => 'dibuat',
                        'pengguna_sebelum' => '',
                        'pengguna_sesudah' => $barang->pengguna,
                        'status_sebelum' => '',
                        'status_sesudah' => $barang->status_barang,
                        'tanggal_perubahan' => now(),
                        'catatan' => 'Dipulihkan dari file backup',
                    ]);
                    $restoredHistory++;
                }
            }
        });

        return redirect()
            ->route('database.index')
            ->with('success', "Restore selesai: {$restoredItems} barang & {$restoredHistory} riwayat dipulihkan" . ($skippedDuplicates > 0 ? " ({$skippedDuplicates} SN duplikat dilewati)." : '.'));
    }

    public function format(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'confirm_format' => ['required', 'string'],
        ], [
            'confirm_format.required' => 'Ketik kata FORMAT untuk mengonfirmasi pengosongan database.',
        ]);

        if (strtoupper(trim($validated['confirm_format'])) !== 'FORMAT') {
            return back()->withErrors([
                'confirm_format' => 'Konfirmasi tidak sesuai. Ketik kata FORMAT dengan benar.',
            ]);
        }

        $deletedItems = Barang::query()->count();
        $deletedHistory = BarangHistory::query()->count();

        DB::transaction(function () {
            BarangHistory::query()->delete();
            Barang::query()->delete();
        });

        return redirect()
            ->route('database.index')
            ->with('success', "Database inventaris berhasil diformat ({$deletedItems} barang dan {$deletedHistory} riwayat dihapus). Akun pengguna tetap aman.");
    }
}
