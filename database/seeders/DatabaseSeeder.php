<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $taxonomy = json_decode(file_get_contents(public_path('assets/category-taxonomy.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach (['shop', 'housing'] as $section) {
            foreach ($taxonomy[$section] as $category) {
                Category::firstOrCreate(['id' => $category['id']], ['name' => $category['name'], 'section' => $section, 'active' => true]);
            }
        }
    }
}
