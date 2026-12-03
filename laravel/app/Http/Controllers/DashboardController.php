<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $countsByStatus = Barang::query()
            ->select('status_barang', DB::raw('COUNT(*) as total'))
            ->groupBy('status_barang')
            ->pluck('total', 'status_barang');

        $statusDistribution = collect(Barang::STATUSES)->map(function (string $status) use ($countsByStatus) {
            return [
                'status' => $status,
                'jumlah' => (int) ($countsByStatus[$status] ?? 0),
            ];
        })->values();

        $totalBarang = $statusDistribution->sum('jumlah');
        $tersedia = (int) ($countsByStatus['Tersedia'] ?? 0);
        $digunakan = (int) ($countsByStatus['Digunakan'] ?? 0);
        $perbaikan = (int) ($countsByStatus['Perbaikan'] ?? 0);
        $rusakHilang = (int) (($countsByStatus['Rusak'] ?? 0) + ($countsByStatus['Hilang'] ?? 0));
        $bermasalah = $perbaikan + $rusakHilang;
        $uniqueModels = Barang::query()->distinct('model_barang')->count('model_barang');
        $uniquePenerima = Barang::query()->whereNotNull('pengguna')->where('pengguna', '!=', '')->distinct('pengguna')->count('pengguna');
        $totalUsers = User::query()->count();

        $recentItems = Barang::query()
            ->latest('tanggal')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.index', [
            'statusDistribution' => $statusDistribution,
            'metrics' => [
                'total' => $totalBarang,
                'uniqueModels' => $uniqueModels,
                'uniquePenerima' => $uniquePenerima,
                'totalUsers' => $totalUsers,
                'tersedia' => $tersedia,
                'digunakan' => $digunakan,
                'perbaikan' => $perbaikan,
                'rusakHilang' => $rusakHilang,
                'bermasalah' => $bermasalah,
            ],
            'recentItems' => $recentItems,
        ]);
    }
}
