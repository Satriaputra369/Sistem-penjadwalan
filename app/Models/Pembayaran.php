<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $fillable = ['program_id', 'skema', 'nilai_kontrak', 'nominal_dp', 'version'];

    protected function casts(): array
    {
        return ['skema' => 'integer', 'nilai_kontrak' => 'decimal:2', 'nominal_dp' => 'decimal:2', 'version' => 'integer'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function termin(): HasMany
    {
        return $this->hasMany(TerminPembayaran::class);
    }
}
