<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VkUserLink extends Model
{
    protected $fillable = [
        'peer_id',
        'vk_user_id',
        'user_id',
        'email',
        'verified_at',
    ];

    protected $casts = [
        'peer_id' => 'integer',
        'vk_user_id' => 'integer',
        'user_id' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
