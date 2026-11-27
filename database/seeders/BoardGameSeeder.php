<?php

namespace Database\Seeders;

use App\Models\BoardGame;
use Illuminate\Database\Seeder;

class BoardGameSeeder extends Seeder
{
    public function run(): void
    {
        BoardGame::truncate();

        // Arcade
        BoardGame::create([
            'name' => 'Tekken 8',
            'platform' => 'arcade',
            'game_type' => 'Файтинг',
            'players' => '1-2 игрока',
            'description' => 'Продолжение культовой серии с динамичными поединками и улучшенной графикой.',
            'rules' => 'Аркадный файтинг с локальной игрой.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Tekken 7',
            'platform' => 'arcade',
            'game_type' => 'Файтинг',
            'players' => '1-2 игрока',
            'description' => 'Популярная часть серии с новым балансом персонажей.',
            'rules' => 'Аркадный файтинг с локальной игрой.',
            'image_path' => 'images/board-games/TEKKEN7.jpg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Street Fighter 6',
            'platform' => 'arcade',
            'game_type' => 'Файтинг',
            'players' => '1-2 игрока',
            'description' => 'Новая глава легендарной серии с улучшенными механиками.',
            'rules' => 'Аркадный файтинг с локальной игрой.',
            'image_path' => 'images/board-games/STREETFIGHTER6.jpg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Mortal Kombat 1',
            'platform' => 'arcade',
            'game_type' => 'Файтинг',
            'players' => '1-2 игрока',
            'description' => 'Перезапуск серии с обновлённой боевой системой.',
            'rules' => 'Аркадный файтинг с локальной игрой.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => false,
        ]);

        // PS5
        BoardGame::create([
            'name' => 'UFC 5',
            'platform' => 'ps5',
            'game_type' => 'Спортивный симулятор / файтинг',
            'players' => '1-2 игрока',
            'description' => 'Реалистичный симулятор боёв с улучшенной физикой и анимацией.',
            'rules' => 'Спортивный симулятор, локальная игра.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'FC 2024',
            'platform' => 'ps5',
            'game_type' => 'Спортивный симулятор',
            'players' => '1-4 игрока',
            'description' => 'Современный футбольный симулятор с командной игрой.',
            'rules' => 'Локальная игра до 4 игроков.',
            'image_path' => 'images/board-games/TEKKEN7.jpg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'NBA 2K24',
            'platform' => 'ps5',
            'game_type' => 'Спортивный симулятор',
            'players' => '1-4 игрока',
            'description' => 'Новая часть баскетбольной серии с обновлёнными составами.',
            'rules' => 'Локальная игра до 4 игроков.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Gran Turismo 7',
            'platform' => 'ps5',
            'game_type' => 'Гоночный симулятор',
            'players' => '1-2 игрока',
            'description' => 'Реалистичный гоночный симулятор с огромным парком авто.',
            'rules' => 'Локальная игра.',
            'image_path' => 'images/board-games/TEKKEN7.jpg',
            'is_active' => true,
        ]);

        // Nintendo Switch
        BoardGame::create([
            'name' => 'Mario Kart 8 Deluxe',
            'platform' => 'switch',
            'game_type' => 'Гоночный аркадный симулятор',
            'players' => '1-4 игрока',
            'description' => 'Весёлые гонки на трассах с бонусами и препятствиями.',
            'rules' => 'Локальная игра до 4 игроков.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Super Smash Bros. Ultimate',
            'platform' => 'switch',
            'game_type' => 'Файтинг',
            'players' => '1-4 игрока',
            'description' => 'Динамичные бои с персонажами Nintendo.',
            'rules' => 'Локальная игра до 4 игроков.',
            'image_path' => 'images/board-games/TEKKEN7.jpg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'The Legend of Zelda: TOTK',
            'platform' => 'switch',
            'game_type' => 'Приключение',
            'players' => '1 игрок',
            'description' => 'Эпическое приключение в открытом мире Хайрула.',
            'rules' => 'Одиночное прохождение.',
            'image_path' => 'images/board-games/TEKKEN8.jpeg',
            'is_active' => true,
        ]);

        BoardGame::create([
            'name' => 'Animal Crossing: New Horizons',
            'platform' => 'switch',
            'game_type' => 'Симулятор жизни',
            'players' => '1-4 игрока',
            'description' => 'Спокойная игра про развитие острова и общение.',
            'rules' => 'Локальная игра до 4 игроков.',
            'image_path' => 'images/board-games/TEKKEN7.jpg',
            'is_active' => true,
        ]);
    }
}
