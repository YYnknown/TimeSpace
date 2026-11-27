<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomReviewPhoto extends Model
{
    protected $fillable = [
        'review_id',
        'path',
    ];

    public function review()
    {
        return $this->belongsTo(RoomReview::class, 'review_id');
    }
}
