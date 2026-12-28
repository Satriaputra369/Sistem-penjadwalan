<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessage extends Model
{
    protected $fillable = [
        'event_key',
        'category',
        'recipient_petugas_id',
        'recipient_mitra_id',
        'requested_by_user_id',
        'recipient_name',
        'recipient_number',
        'message',
        'status',
        'attempts',
        'provider_message_id',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function recipientMitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'recipient_mitra_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }
}
