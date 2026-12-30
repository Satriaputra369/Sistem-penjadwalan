<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Petugas extends Model
{
    protected $table = 'petugas';

    protected $fillable = ['user_id', 'nama', 'peran', 'peran_kedua', 'kontak', 'foto_profil'];

    public function peranList(): array
    {
        return array_values(array_filter([$this->peran, $this->peran_kedua]));
    }

    public function formattedKontak(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->kontak) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return preg_replace('/(\d{4})(?=\d)/', '$1-', $digits);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_petugas')
            ->withPivot(['honor', 'status_honor', 'honor_tanggal_dibayar', 'honor_bukti_transfer_path', 'honor_bukti_transfer_name', 'highlight_color'])
            ->withTimestamps();
    }

    public function staffPrograms(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_petugas')
            ->withPivot(['status_honor', 'highlight_color'])
            ->withTimestamps();
    }
}
