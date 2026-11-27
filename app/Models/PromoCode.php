<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'discount_percent',
        'usage_limit',
        'times_used',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getRemainingUsesAttribute()
    {
        return max(0, $this->usage_limit - $this->times_used);
    }
}
