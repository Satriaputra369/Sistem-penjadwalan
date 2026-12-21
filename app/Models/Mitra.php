<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mitra extends Model
{
    protected $fillable = ['nama', 'jenis', 'pic', 'whatsapp', 'alamat'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
