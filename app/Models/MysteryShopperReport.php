<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MysteryShopperReport extends Model
{
    protected $fillable = [
        'task_id',
        'order_id',
        'user_id',
        'booking_score',
        'cleanliness_score',
        'staff_score',
        'room_match_score',
        'menu_score',
        'comment',
    ];

    public function task()
    {
        return $this->belongsTo(MysteryShopperTask::class, 'task_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
