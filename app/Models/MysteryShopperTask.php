<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MysteryShopperTask extends Model
{
    protected $fillable = [
        'user_id',
        'room_id',
        'order_id',
        'title',
        'description',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function report()
    {
        return $this->hasOne(MysteryShopperReport::class, 'task_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Ожидает бронирование',
            'booked' => 'Бронирование привязано',
            'completed' => 'Выполнено',
            'cancelled' => 'Отменено',
            default => (string) ($this->status ?? '—'),
        };
    }
}
