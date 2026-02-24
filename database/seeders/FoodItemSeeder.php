<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use Illuminate\Database\Seeder;

class FoodItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Food
            ['name' => 'Nasi Goreng', 'description' => 'Fried rice with egg and vegetables', 'price' => 25000, 'category' => 'food'],
            ['name' => 'Mie Goreng', 'description' => 'Fried noodles with egg and vegetables', 'price' => 23000, 'category' => 'food'],
            ['name' => 'Ayam Bakar', 'description' => 'Grilled chicken with sambal', 'price' => 35000, 'category' => 'food'],
            ['name' => 'Soto Ayam', 'description' => 'Chicken soup with rice', 'price' => 28000, 'category' => 'food'],
            ['name' => 'Gado-Gado', 'description' => 'Vegetables with peanut sauce', 'price' => 22000, 'category' => 'food'],
            ['name' => 'Rendang', 'description' => 'Slow-cooked beef in coconut milk and spices', 'price' => 40000, 'category' => 'food'],

            // Beverages
            ['name' => 'Es Teh Manis', 'description' => 'Iced sweet tea', 'price' => 8000, 'category' => 'beverage'],
            ['name' => 'Es Jeruk', 'description' => 'Iced fresh orange juice', 'price' => 12000, 'category' => 'beverage'],
            ['name' => 'Kopi Hitam', 'description' => 'Black coffee', 'price' => 10000, 'category' => 'beverage'],
            ['name' => 'Jus Alpukat', 'description' => 'Avocado juice with milk', 'price' => 18000, 'category' => 'beverage'],
            ['name' => 'Air Mineral', 'description' => 'Mineral water 600ml', 'price' => 5000, 'category' => 'beverage'],
            ['name' => 'Es Campur', 'description' => 'Mixed ice dessert drink', 'price' => 15000, 'category' => 'beverage'],
        ];

        foreach ($items as $item) {
            FoodItem::create(array_merge($item, ['is_available' => true]));
        }
    }
}
