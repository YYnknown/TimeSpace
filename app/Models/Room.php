<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $table = 'rooms';

    protected $primaryKey = 'room_id';   // ← ВАЖНО
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'name',
        'preview_img',
        'price_per_minute',
        'booking_mode',
        'tables_count',
        'max_people',
        'is_active',
        'description',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class, 'room_id', 'room_id');
    }

    public function reviews()
    {
        return $this->hasMany(RoomReview::class, 'room_id', 'room_id');
    }
}
