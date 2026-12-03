<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'barang_id',
        'user_id',
        'diubah_oleh',
        'aksi',
        'pengguna_sebelum',
        'pengguna_sesudah',
        'status_sebelum',
        'status_sesudah',
        'tanggal_perubahan',
        'catatan',
    ];

    protected $casts = [
        'tanggal_perubahan' => 'datetime',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
