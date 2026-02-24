<?php

namespace Database\Seeders;

use App\Models\Table;
use Illuminate\Database\Seeder;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        $total = config('restaurant.total_tables');

        for ($i = 1; $i <= $total; $i++) {
            Table::create([
                'number' => $i,
                'status' => 'available',
            ]);
        }
    }
}
