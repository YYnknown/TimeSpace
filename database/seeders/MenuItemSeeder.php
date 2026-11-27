<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $itemsByCategory = [
            'drinks' => [
                ['legacy_name' => 'Cappuccino', 'name' => 'Капучино', 'description' => 'Эспрессо с плотной молочной пеной', 'price' => 220],
                ['legacy_name' => 'Latte', 'name' => 'Латте', 'description' => 'Мягкий кофейный напиток с молоком', 'price' => 240],
                ['legacy_name' => 'Matcha Latte', 'name' => 'Матча латте', 'description' => 'Напиток на основе матча и молока', 'price' => 260],
                ['legacy_name' => 'Homemade Lemonade', 'name' => 'Домашний лимонад', 'description' => 'Освежающий цитрусовый лимонад со льдом', 'price' => 210],
                ['legacy_name' => 'Sea Buckthorn Tea', 'name' => 'Облепиховый чай', 'description' => 'Теплый напиток с облепихой и медом', 'price' => 230],
            ],
            'snacks' => [
                ['legacy_name' => 'French Fries', 'name' => 'Картофель фри', 'description' => 'Хрустящий фри с фирменным соусом', 'price' => 260],
                ['legacy_name' => 'Chicken Nuggets', 'name' => 'Куриные наггетсы', 'description' => 'Подаются с кетчупом и чесночным соусом', 'price' => 290],
                ['legacy_name' => 'Mozzarella Sticks', 'name' => 'Сырные палочки', 'description' => 'Обжаренная моцарелла в панировке', 'price' => 320],
                ['legacy_name' => 'Nachos with Salsa', 'name' => 'Начос с сальсой', 'description' => 'Кукурузные чипсы с томатной сальсой', 'price' => 280],
                ['legacy_name' => 'Garlic Croutons', 'name' => 'Чесночные гренки', 'description' => 'Ржаные гренки с чесноком и пармезаном', 'price' => 240],
            ],
            'hot-dinner' => [
                ['legacy_name' => 'Chicken Quesadilla', 'name' => 'Кесадилья с курицей', 'description' => 'Тортилья с курицей и расплавленным сыром', 'price' => 380],
                ['legacy_name' => 'Carbonara Pasta', 'name' => 'Паста карбонара', 'description' => 'Сливочная паста с беконом и пармезаном', 'price' => 450],
                ['legacy_name' => 'Caesar Salad', 'name' => 'Салат цезарь', 'description' => 'Курица, листья салата, сухарики и пармезан', 'price' => 390],
                ['legacy_name' => 'Classic Burger', 'name' => 'Классический бургер', 'description' => 'Говяжья котлета, сыр, овощи и соус', 'price' => 470],
                ['legacy_name' => 'Tomato Soup', 'name' => 'Томатный суп', 'description' => 'Подается с хрустящими гренками', 'price' => 310],
            ],
        ];

        foreach ($itemsByCategory as $slug => $items) {
            $category = Category::where('slug', $slug)->first();
            if (! $category) {
                continue;
            }

            foreach ($items as $item) {
                $menuItem = MenuItem::where('category_id', $category->id)
                    ->whereIn('name', [$item['name'], $item['legacy_name']])
                    ->first();

                if (! $menuItem) {
                    $menuItem = new MenuItem();
                    $menuItem->category_id = $category->id;
                }

                $menuItem->name = $item['name'];
                $menuItem->description = $item['description'];
                $menuItem->price = $item['price'];
                $menuItem->stock = 100;
                $menuItem->image_url = null;
                $menuItem->save();
            }
        }
    }
}
