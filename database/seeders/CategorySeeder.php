<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $parents = [];

            foreach ([
                ['Electronics', 'electronics', 'devices'],
                ['Mobiles and Tablets', 'mobiles-and-tablets', 'smartphone'],
                ['Computers and Laptops', 'computers-and-laptops', 'laptop_mac'],
                ['Vehicles', 'vehicles', 'directions_car'],
                ['Furniture', 'furniture', 'chair'],
                ['Home Appliances', 'home-appliances', 'kitchen'],
                ['Fashion and Clothing', 'fashion-and-clothing', 'checkroom'],
                ['Shoes and Accessories', 'shoes-and-accessories', 'hiking'],
                ['Books and Education', 'books-and-education', 'menu_book'],
                ['Sports and Fitness', 'sports-and-fitness', 'sports_cricket'],
                ['Kids and Toys', 'kids-and-toys', 'toys'],
                ['Property', 'property', 'home_work'],
                ['Home and Garden', 'home-and-garden', 'yard'],
                ['Tools and Equipment', 'tools-and-equipment', 'handyman'],
                ['Musical Instruments', 'musical-instruments', 'music_note'],
                ['Other Items', 'other-items', 'category'],
            ] as [$name, $slug, $icon]) {
                $parents[$slug] = Category::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'icon' => $icon, 'is_active' => true],
                );
            }

            foreach ([
                ['Televisions', 'televisions', 'tv', 'electronics'],
                ['Cameras', 'cameras', 'photo_camera', 'electronics'],
                ['Audio', 'audio', 'headphones', 'electronics'],
                ['Gaming', 'gaming', 'sports_esports', 'electronics'],
                ['Accessories', 'electronics-accessories', 'cable', 'electronics'],
                ['Smartphones', 'smartphones', 'phone_android', 'mobiles-and-tablets'],
                ['Tablets', 'tablets', 'tablet_mac', 'mobiles-and-tablets'],
                ['Smart Watches', 'smart-watches', 'watch', 'mobiles-and-tablets'],
                ['Laptops', 'laptops', 'laptop', 'computers-and-laptops'],
                ['Monitors', 'monitors', 'monitor', 'computers-and-laptops'],
                ['Desktops', 'desktops', 'desktop_windows', 'computers-and-laptops'],
                ['Cars', 'cars', 'directions_car', 'vehicles'],
                ['Motorcycles', 'motorcycles', 'two_wheeler', 'vehicles'],
                ['Bicycles', 'bicycles', 'pedal_bike', 'vehicles'],
                ['Spare Parts', 'spare-parts', 'build', 'vehicles'],
                ['Sofas', 'sofas', 'weekend', 'furniture'],
                ['Beds', 'beds', 'bed', 'furniture'],
                ['Tables', 'tables', 'table_restaurant', 'furniture'],
                ['Chairs', 'chairs', 'chair_alt', 'furniture'],
                ['Office Furniture', 'office-furniture', 'desk', 'furniture'],
                ['Refrigerators', 'refrigerators', 'kitchen', 'home-appliances'],
                ['Air Conditioners', 'air-conditioners', 'ac_unit', 'home-appliances'],
            ] as [$name, $slug, $icon, $parentSlug]) {
                Category::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'icon' => $icon,
                        'parent_id' => $parents[$parentSlug]->id,
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}
