<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TerminPembayaran extends Model
{
    protected $fillable = ['pembayaran_id', 'nama', 'jatuh_tempo', 'tanggal_dibayar', 'nominal', 'status', 'bukti_transfer_path', 'bukti_transfer_name'];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date', 'tanggal_dibayar' => 'date', 'nominal' => 'decimal:2'];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }
}
