<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'room_id',
        'promo_code_id',
        'promo_code',
        'discount_percent',
        'discount_amount',
        'start_time',
        'end_time',
        'people_count',
        'booking_mode',
        'tables_count',
        'table_numbers',
        'total_price',
        'status',
    ];

    protected $casts = [
        'table_numbers' => 'array',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id', 'room_id');
    }

    public function items()
    {
        return $this->hasMany(OrderMenuItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    /**
     * One of: upcoming, in_progress, cancelled, completed
     */
    public function uiStatus(): string
    {
        if (($this->status ?? null) === 'cancelled') {
            return 'cancelled';
        }

        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        $now = now();

        if ($now->lt($start)) {
            return 'upcoming';
        }

        if ($now->gte($start) && $now->lt($end)) {
            return 'in_progress';
        }

        return 'completed';
    }

    public function uiStatusLabel(): string
    {
        return match ($this->uiStatus()) {
            'upcoming' => 'Предстоит',
            'in_progress' => 'Идёт',
            'cancelled' => 'Отменено',
            'completed' => 'Завершено',
            default => '—',
        };
    }

    public function canCancel(): bool
    {
        return $this->uiStatus() === 'upcoming';
    }
}
