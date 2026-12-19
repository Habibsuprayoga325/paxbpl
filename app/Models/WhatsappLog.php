<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappLog extends Model
{
    public $timestamps = false;

    protected $table = 'whatsapp_logs';

    protected $fillable = [
        'user_id',
        'nomor',
        'provider',
        'pesan',
        'status',
        'respons',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
