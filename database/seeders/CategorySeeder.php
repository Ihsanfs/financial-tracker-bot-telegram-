<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Kategori Pemasukan
            ['name' => 'Gaji', 'type' => 'income', 'icon' => '💼'],
            ['name' => 'Bonus', 'type' => 'income', 'icon' => '🎁'],
            ['name' => 'Freelance', 'type' => 'income', 'icon' => '💻'],
            ['name' => 'Investasi', 'type' => 'income', 'icon' => '📈'],
            ['name' => 'Hadiah', 'type' => 'income', 'icon' => '🎉'],

            // Kategori Pengeluaran
            ['name' => 'Makan', 'type' => 'expense', 'icon' => '🍔'],
            ['name' => 'Transportasi', 'type' => 'expense', 'icon' => '🚗'],
            ['name' => 'Tempat Tinggal', 'type' => 'expense', 'icon' => '🏠'],
            ['name' => 'Hiburan', 'type' => 'expense', 'icon' => '🎬'],
            ['name' => 'Belanja', 'type' => 'expense', 'icon' => '🛍️'],
            ['name' => 'Utilitas', 'type' => 'expense', 'icon' => '💡'],
            ['name' => 'Internet', 'type' => 'expense', 'icon' => '📡'],
            ['name' => 'Kesehatan', 'type' => 'expense', 'icon' => '⚕️'],
            ['name' => 'Pendidikan', 'type' => 'expense', 'icon' => '📚'],
            ['name' => 'Lainnya', 'type' => 'expense', 'icon' => '❓'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name'], 'type' => $category['type']],
                ['icon' => $category['icon']]
            );
        }
    }
}
