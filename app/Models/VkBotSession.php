<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VkBotSession extends Model
{
    protected $fillable = [
        'peer_id',
        'step',
        'payload',
    ];

    protected $casts = [
        'peer_id' => 'integer',
        'payload' => 'array',
    ];
}
