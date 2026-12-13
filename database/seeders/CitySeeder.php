<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        // Roughly by size, so the picker puts the big cities first.
        $rows = [
            ['baku', 'Bakı', 'Baku'], ['ganja', 'Gəncə', 'Ganja'], ['sumqayit', 'Sumqayıt', 'Sumgait'],
            ['mingachevir', 'Mingəçevir', 'Mingachevir'], ['shirvan', 'Şirvan', 'Shirvan'],
            ['lankaran', 'Lənkəran', 'Lankaran'], ['nakhchivan', 'Naxçıvan', 'Nakhchivan'],
            ['shaki', 'Şəki', 'Shaki'], ['yevlakh', 'Yevlax', 'Yevlakh'], ['khankendi', 'Xankəndi', 'Khankendi'],
            ['quba', 'Quba', 'Quba'], ['khachmaz', 'Xaçmaz', 'Khachmaz'], ['gabala', 'Qəbələ', 'Gabala'],
            ['shamakhi', 'Şamaxı', 'Shamakhi'], ['barda', 'Bərdə', 'Barda'], ['sabirabad', 'Sabirabad', 'Sabirabad'],
            ['salyan', 'Salyan', 'Salyan'], ['masalli', 'Masallı', 'Masalli'], ['zaqatala', 'Zaqatala', 'Zaqatala'],
            ['goychay', 'Göyçay', 'Goychay'], ['shamkir', 'Şəmkir', 'Shamkir'], ['gazakh', 'Qazax', 'Gazakh'],
            ['agdash', 'Ağdaş', 'Agdash'], ['imishli', 'İmişli', 'Imishli'], ['jalilabad', 'Cəlilabad', 'Jalilabad'],
            ['fuzuli', 'Füzuli', 'Fuzuli'], ['tovuz', 'Tovuz', 'Tovuz'], ['astara', 'Astara', 'Astara'],
            ['ismayilli', 'İsmayıllı', 'Ismayilli'], ['lerik', 'Lerik', 'Lerik'], ['agstafa', 'Ağstafa', 'Agstafa'],
        ];

        foreach ($rows as $i => [$slug, $az, $en]) {
            City::query()->updateOrCreate(['slug' => $slug], [
                'name_az' => $az, 'name_en' => $en, 'sort_order' => ($i + 1) * 10, 'is_active' => true,
            ]);
        }
    }
}
