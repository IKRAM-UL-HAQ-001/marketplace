<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // slug, Azerbaijani, English, icon key (see resources/views/components/glyph.blade.php)
        $rows = [
            ['electronics', 'Elektronika', 'Electronics', 'tv'],
            ['phones', 'Telefonlar və planşetlər', 'Phones & tablets', 'phone'],
            ['computers', 'Kompüterlər və noutbuklar', 'Computers & laptops', 'laptop'],
            ['appliances', 'Məişət texnikası', 'Home appliances', 'plug'],
            ['furniture', 'Mebel', 'Furniture', 'sofa'],
            ['clothing', 'Geyim və ayaqqabı', 'Clothing & shoes', 'shirt'],
            ['kids', 'Uşaq aləmi', 'Kids & baby', 'teddy'],
            ['books', 'Kitablar və hobbi', 'Books & hobbies', 'book'],
            ['sports', 'İdman və istirahət', 'Sports & outdoor', 'ball'],
            ['home-garden', 'Ev və bağ', 'Home & garden', 'plant'],
            ['vehicles', 'Nəqliyyat və ehtiyat hissələri', 'Vehicles & parts', 'car'],
            ['tools', 'Alət və avadanlıq', 'Tools & equipment', 'wrench'],
            ['music', 'Musiqi alətləri', 'Musical instruments', 'guitar'],
            ['other', 'Digər', 'Other', 'tag'],
        ];

        foreach ($rows as $i => [$slug, $az, $en, $icon]) {
            Category::query()->updateOrCreate(['slug' => $slug], [
                'name_az' => $az, 'name_en' => $en, 'icon' => $icon, 'sort_order' => ($i + 1) * 10, 'is_active' => true,
            ]);
        }
    }
}
