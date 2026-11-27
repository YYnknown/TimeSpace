<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoardGame extends Model
{
    protected $table = 'board_games';

    protected $fillable = [
        'name',
        'description',
        'game_type',
        'players',
        'platform',
        'rules',
        'image_path',
        'is_active',
    ];
}
