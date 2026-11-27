<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Room;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        Room::insert([
            [
                'name' => 'Настольные игры',
                'preview_img' => 'rooms/board/board1.jpg',
                'price_per_minute' => 4,
                'is_active' => true,
                'description' => 'Уютная комната для настольных игр.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Караоке Комната',
                'preview_img' => 'rooms/karaoke/karaoke1.jpg', 
                'price_per_minute' => 4,
                'is_active' => true,
                'description' => 'Профессиональная караоке-комната.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
