<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    use HasFactory;

    public const STATUSES = [
        'Tersedia',
        'Digunakan',
        'Perbaikan',
        'Rusak',
        'Hilang',
    ];

    protected $fillable = [
        'user_id',
        'nama_barang',
        'model_barang',
        'sn_barang',
        'pengguna',
        'gambar',
        'qrcode',
        'tanggal',
        'status_barang',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BarangHistory::class)->orderByDesc('tanggal_perubahan');
    }
}
