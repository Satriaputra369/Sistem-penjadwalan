<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Program extends Model
{
    protected $fillable = [
        'mitra_id', 'jenis', 'nama', 'highlight_color', 'tanggal_mulai', 'tanggal_selesai',
        'jam', 'lokasi', 'patokan', 'status', 'sertifikat_tanggal',
        'latitude', 'longitude', 'google_place_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'sertifikat_tanggal' => 'date',
            'highlight_color' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function petugas(): BelongsToMany
    {
        return $this->belongsToMany(Petugas::class, 'program_petugas')
            ->withPivot(['honor', 'status_honor', 'honor_tanggal_dibayar', 'honor_bukti_transfer_path', 'honor_bukti_transfer_name', 'highlight_color'])
            ->withTimestamps();
    }

    public function staffPetugas(): BelongsToMany
    {
        return $this->belongsToMany(Petugas::class, 'program_petugas')
            ->withPivot(['status_honor'])
            ->withTimestamps();
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class);
    }
}
