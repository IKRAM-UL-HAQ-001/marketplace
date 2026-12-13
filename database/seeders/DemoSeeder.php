<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\City;
use App\Models\ContactMessage;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\ImageProcessor;
use App\Support\Art;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Demo marketplace content for local testing and screenshots.
 *
 *   php artisan migrate:fresh --seeder=DemoSeeder
 *
 * Creates an administrator, five sellers and two buyers, 48 Azerbaijani listings
 * across all categories (44 live, 2 awaiting moderation, 1 sold, 1 rejected),
 * saved listings, inbox messages and 14 days of view statistics.
 *
 * Photos: every listing looks for real photos in database/seed-images/{key}-1.jpg,
 * {key}-2.jpg, {key}-3.jpg. They are re-encoded to WebP (display + thumbnail) under
 * storage/app/public/demo/. A listing without photo files falls back to a flat
 * illustration so the seeder never breaks.
 *
 * The seeded database and demo photos are committed so a fresh clone works at once.
 * Logins are listed in TEST_CREDENTIALS.md. Refuses to run in production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'DemoPass123';

    public const ADMIN_PASSWORD = 'AdminPass123';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder is disabled in production.');

            return;
        }

        $this->call([CategorySeeder::class, CitySeeder::class]);
        mt_srand(2026);

        $accounts = $this->users();
        $sellers = $accounts['sellers'];
        $categories = Category::query()->get()->keyBy('slug');
        $cities = City::query()->get()->keyBy('slug');
        $disk = Storage::disk(config('marketplace.upload_disk'));
        $processor = app(ImageProcessor::class);
        $palettes = array_keys(Art::PALETTES);
        $withPhotos = 0;

        $disk->deleteDirectory('demo');

        foreach ($this->items() as $i => [$key, $cat, $title, $text, $price, $condition, $negotiable, $city, $district, $status]) {
            $seller = $sellers[$i % count($sellers)];
            $category = $categories[$cat];
            $live = $status === 'active';

            $listing = Listing::query()->create([
                'seller_id' => $seller->id,
                'category_id' => $category->id,
                'city_id' => $cities[$city]->id,
                'title' => $title,
                'description' => $text."\n\nƏlaqə üçün zəng edin, görüş mümkündür.",
                'price' => $price,
                'is_negotiable' => $negotiable,
                'condition' => $condition,
                'district' => $district,
                'contact_name' => $seller->name,
                'contact_phone' => $seller->phone,
                'contact_email' => $seller->email,
                'has_whatsapp' => $i % 4 !== 3,
                'address' => $district ? $district.' rayonu, nümunə küçəsi '.(10 + $i) : null,
                'status' => $status,
                'rejection_reason' => $status === 'rejected' ? 'Şəkillər məhsulu aydın göstərmir. Zəhmət olmasa daha işıqlı şəkillər əlavə edin.' : null,
                'published_at' => $status === 'pending' ? null : now()->subHours(3 + $i * 9 + mt_rand(0, 6)),
                'expires_at' => $status === 'pending' ? null : now()->addDays(60 - intdiv($i, 3)),
                'sold_at' => $status === 'sold' ? now()->subDays(2) : null,
            ]);

            $stored = $this->photos($processor, $key);
            if ($stored) {
                $withPhotos++;
            } else {
                $stored = $this->illustrations($disk, $key, $category->icon, $palettes, $i);
            }

            $first = null;
            foreach ($stored as $n => $file) {
                $image = ListingImage::query()->create([
                    'listing_id' => $listing->id, 'path' => $file['path'], 'thumb_path' => $file['thumb_path'],
                    'width' => $file['width'], 'height' => $file['height'], 'sort_order' => $n,
                ]);
                $first ??= $image;
            }

            $listing->forceFill([
                'cover_path' => $first->path, 'cover_thumb_path' => $first->thumb_path,
                'cover_width' => $first->width, 'cover_height' => $first->height, 'images_count' => count($stored),
            ])->saveQuietly();

            if ($live) {
                $this->stats($listing, $i);
            }
        }

        $this->extras($accounts);

        // Counters on categories/cities are normally kept by the observer; recount once in bulk.
        foreach (Category::query()->get() as $c) {
            $c->update(['listings_count' => Listing::query()->live()->where('category_id', $c->id)->count()]);
        }
        foreach (City::query()->get() as $c) {
            $c->update(['listings_count' => Listing::query()->live()->where('city_id', $c->id)->count()]);
        }

        $this->command?->info('Demo data ready ('.Listing::query()->count().' listings, '.$withPhotos.' with real photos). See TEST_CREDENTIALS.md');
    }

    /** @return array{admin: User, sellers: list<User>, buyers: list<User>} */
    private function users(): array
    {
        $baku = City::query()->where('slug', 'baku')->value('id');
        $rows = [
            // email, name, phone, role, admin?
            ['admin@marketplace.test', 'Admin Marketplace', '+994500000001', 'seller', true],
            ['seller1@marketplace.test', 'Aysel Məmmədova', '+994501234501', 'seller', false],
            ['seller2@marketplace.test', 'Elvin Həsənov', '+994551234502', 'seller', false],
            ['seller3@marketplace.test', 'Nigar Quliyeva', '+994701234503', 'seller', false],
            ['seller4@marketplace.test', 'Rəşad Əliyev', '+994771234504', 'seller', false],
            ['seller5@marketplace.test', 'Günel İsmayılova', '+994991234505', 'seller', false],
            ['buyer@marketplace.test', 'Tural Hüseynov', '+994501234599', 'buyer', false],
            ['buyer2@marketplace.test', 'Leyla Babayeva', '+994551234598', 'buyer', false],
        ];

        $out = ['admin' => null, 'sellers' => [], 'buyers' => []];
        foreach ($rows as [$email, $name, $phone, $role, $admin]) {
            $user = User::query()->withTrashed()->firstOrNew(['email' => $email]);
            $user->fill([
                'name' => $name, 'phone' => $phone, 'role' => $role, 'status' => 'active',
                'password' => $admin ? self::ADMIN_PASSWORD : self::PASSWORD,
                'email_verified_at' => now(), 'city_id' => $baku,
            ]);
            $user->is_admin = $admin;
            $user->deleted_at = null;
            $user->save();

            if ($admin) {
                $out['admin'] = $user;
            } elseif ($role === 'seller') {
                $out['sellers'][] = $user;
            } else {
                $out['buyers'][] = $user;
            }
        }

        return $out;
    }

    /**
     * Real photos from database/seed-images, re-encoded to WebP.
     *
     * @return list<array{path: string, thumb_path: string, width: int, height: int}>
     */
    private function photos(ImageProcessor $processor, string $key): array
    {
        $stored = [];
        foreach ([1, 2, 3] as $n) {
            $file = database_path('seed-images/'.$key.'-'.$n.'.jpg');
            if (! is_file($file)) {
                continue;
            }
            $stored[] = $processor->store(new UploadedFile($file, basename($file), 'image/jpeg', null, true), 'demo', $key.'-'.$n);
        }

        return $stored;
    }

    /** Fallback when a listing has no photo files: flat illustrations (not used when photos exist). */
    private function illustrations($disk, string $key, string $icon, array $palettes, int $i): array
    {
        $stored = [];
        foreach ([0, 1] as $n) {
            $path = 'demo/'.$key.'-art-'.($n + 1).'.svg';
            $disk->put($path, Art::svg($icon, $palettes[($i + $n * 2) % count($palettes)], '#F5EEE2'), 'public');
            $stored[] = ['path' => $path, 'thumb_path' => $path, 'width' => 800, 'height' => 800];
        }

        return $stored;
    }

    /** Saved listings and inbox items so every screen has something to show. */
    private function extras(array $accounts): void
    {
        $live = Listing::query()->live()->orderBy('id')->pluck('id')->all();
        foreach ($accounts['buyers'] as $b => $buyer) {
            foreach (array_slice($live, 3 + $b * 7, 6) as $listingId) {
                Favorite::query()->firstOrCreate(['user_id' => $buyer->id, 'listing_id' => $listingId], ['created_at' => now()->subDays(mt_rand(0, 6))]);
            }
        }

        ContactMessage::query()->create([
            'type' => 'contact', 'status' => 'new', 'name' => 'Kamran Rzayev', 'email' => 'kamran@example.test',
            'subject' => 'Əməkdaşlıq təklifi', 'message' => 'Salam, saytınızda reklam yerləşdirmək üçün hansı şərtlər var?', 'locale' => 'az',
        ]);
        ContactMessage::query()->create([
            'type' => 'complaint', 'status' => 'open', 'user_id' => $accounts['buyers'][0]->id, 'name' => $accounts['buyers'][0]->name,
            'email' => $accounts['buyers'][0]->email, 'subject' => 'Satıcı cavab vermir', 'message' => 'Elanda göstərilən nömrə işləmir, zəhmət olmasa yoxlayın.', 'locale' => 'az',
        ]);
        ContactMessage::query()->create([
            'type' => 'report', 'status' => 'new', 'listing_id' => $live[5] ?? null, 'name' => 'Anonim istifadəçi',
            'email' => 'report@example.test', 'subject' => 'Elan haqqında şikayət', 'message' => 'Qiymət bazar qiymətindən çox aşağıdır, aldatma ola bilər.', 'locale' => 'az',
        ]);
    }

    /** Fourteen days of plausible traffic; counters match the roll-up. */
    private function stats(Listing $listing, int $i): void
    {
        $total = 0;
        $contacts = 0;
        $saves = 0;
        $age = (int) $listing->published_at->diffInDays(now());

        for ($d = 13; $d >= 0; $d--) {
            if ($d > $age) {
                continue;
            }
            $views = (int) max(0, round((mt_rand(2, 18) + (14 - $d) * 0.9) * (1.3 - ($i % 7) * 0.12)));
            $c = $views > 6 ? mt_rand(0, 3) : 0;
            $s = $views > 8 ? mt_rand(0, 2) : 0;
            DB::table('listing_daily_stats')->insert([
                'listing_id' => $listing->id, 'stat_date' => now()->subDays($d)->toDateString(),
                'seller_id' => $listing->seller_id, 'views' => $views, 'contacts' => $c, 'saves' => $s,
            ]);
            $total += $views;
            $contacts += $c;
            $saves += $s;
        }

        $listing->forceFill([
            'view_count' => $total + mt_rand(0, 40), 'contact_count' => $contacts, 'save_count' => $saves,
        ])->saveQuietly();
    }

    /**
     * photo key, category slug, title, description, price (AZN), condition, negotiable, city slug, district, status
     *
     * @return list<array>
     */
    private function items(): array
    {
        $a = 'active';

        return [
            // Electronics
            ['retro-tv', 'electronics', 'Retro televizor, taxta korpuslu', 'İşləkdir, kolleksiya və ya dekor üçün əladır. Korpusu səliqəlidir, pultu yoxdur.', 90, 'fair', true, 'baku', 'Nəsimi', $a],
            ['headphones', 'electronics', 'Koss qulaqlıq, klassik model', 'Səsi təmiz, yastıqcıqları yenilənib. Gündəlik dinləmək üçün rahatdır.', 35, 'good', true, 'baku', 'Yasamal', $a],
            ['playdate', 'electronics', 'Playdate portativ oyun konsolu', 'Sarı rəngli, kiçik və maraqlı konsol. Şarj kabeli və qutusu ilə.', 150, 'like_new', false, 'baku', 'Səbail', $a],
            ['camera', 'electronics', 'Canon güzgülü fotoaparat + mikrofon', 'DSLR, 18-55 mm obyektiv, Rode mikrofon və çanta ilə. Video çəkilişi üçün də uyğundur.', 520, 'good', true, 'baku', 'Nərimanov', $a],
            ['speaker', 'electronics', 'Portativ Bluetooth dinamik', 'Bir şarjla 10 saat işləyir, səsi güclüdür. Təzə kimidir.', 40, 'like_new', true, 'sumqayit', null, $a],

            // Phones & tablets
            ['iphone', 'phones', 'iPhone 12 mini, 128 GB', 'Batareya 88%. Ekran qoruyucu və qabıq daxildir, qutusu var.', 620, 'like_new', true, 'baku', 'Binəqədi', $a],
            ['galaxy', 'phones', 'Samsung Galaxy A5, ağ', 'Heç bir problemi yoxdur, şarj cihazı ilə satılır. İkinci telefon kimi ideal.', 150, 'good', true, 'sumqayit', null, $a],
            ['ipad', 'phones', 'iPad mini 64 GB, Wi-Fi', 'Dərs və kitab oxumaq üçün istifadə olunub. Qabığı və adapteri ilə.', 340, 'like_new', false, 'baku', 'Xətai', $a],

            // Computers
            ['laptop', 'computers', 'Apple MacBook noutbuk, 13"', '8 GB RAM, 256 GB SSD. Batareya 5 saat tutur, şarj cihazı orijinaldır.', 980, 'good', true, 'baku', 'Nərimanov', $a],
            ['imac', 'computers', 'Apple iMac monoblok, 21.5"', 'Ekran təmizdir, klaviatura və siçan daxildir. Ofis və dərs üçün çox rahatdır.', 750, 'good', true, 'ganja', null, $a],
            ['desktop', 'computers', 'Kompüter dəsti: monitor + klaviatura', 'İş və ya tələbə üçün tam komplekt. Sürətli işləyir, SSD quraşdırılıb.', 380, 'good', true, 'baku', 'Sabunçu', $a],
            ['keyboard', 'computers', 'Mexaniki klaviatura, RGB işıqlı', 'Mavi switch, az istifadə olunub. Əl dayağı hədiyyə.', 55, 'like_new', false, 'baku', 'Nizami', $a],

            // Home appliances
            ['washer', 'appliances', 'Samsung paltaryuyan maşın', 'İşləkdir, bütün proqramlar normal gedir. Çatdırılma razılaşma ilə.', 190, 'fair', true, 'baku', 'Nizami', $a],
            ['microwave', 'appliances', 'Mikrodalğalı soba 20 litr', 'Bütün rejimlər işləyir, içi təmizdir. Mətbəx üçün yığcam.', 45, 'good', true, 'shirvan', null, $a],
            ['vacuum', 'appliances', 'Retro Electrolux tozsoran', 'Kolleksiya və ya dekor üçün. Motor işləyir, görünüşü əla saxlanılıb.', 60, 'fair', true, 'baku', 'Yasamal', $a],
            ['samovar', 'appliances', 'Antik mis samovar formalı lampa', 'Mis-sarı rəngli, ənənəvi çay mədəniyyətinə həsr olunmuş dekorativ əşya.', 120, 'good', false, 'lankaran', null, $a],
            ['teaglass', 'appliances', 'Armudu stəkan dəsti (6 ədəd) + nəlbəki', 'Yeni, qutusunda. Çay süfrəsi üçün ideal hədiyyə.', 25, 'new', false, 'shaki', null, $a],
            ['fridge', 'appliances', 'Mini soyuducu, ofis və ya otaq üçün', 'Kiçik həcmli, səssiz işləyir. Dondurucu bölməsi var.', 110, 'good', true, 'mingachevir', null, $a],

            // Furniture
            ['bed', 'furniture', 'İki nəfərlik çarpayı + matras', 'Metal çərçivəli, 160x200. Köçdüyümüz üçün satırıq.', 380, 'good', true, 'sumqayit', null, $a],
            ['armchair', 'furniture', 'Rahat kreslo, tünd rəngli', 'Yumşaq oturacaq, ayaq altlığı ilə. Qonaq otağı üçün çox yaraşır.', 140, 'good', true, 'baku', 'Nərimanov', $a],
            ['table', 'furniture', 'Taxta yemək masası', 'Möhkəm taxtadan, 6 nəfərlik. Üstü cızıqsızdır.', 260, 'good', true, 'quba', null, $a],

            // Clothing
            ['handbag', 'clothing', 'Dəri qadın çantası, qəhvəyi', 'Təbii dəri, iki bölməli. Rəngi solmayıb, çiyin qayışı ilə.', 65, 'like_new', true, 'baku', 'Nəsimi', 'pending'],
            ['sneakers', 'clothing', 'Nike idman ayaqqabısı, 42 ölçü', 'Orijinal, bir mövsüm geyinilib. Qaçış və gündəlik üçün.', 55, 'good', true, 'baku', 'Binəqədi', $a],

            // Kids
            ['crib', 'kids', 'Uşaq bələyi (hörmə səbət)', 'Əl işi, yüngül və gözəl. Yeni doğulmuş körpələr üçün.', 70, 'good', true, 'ganja', null, $a],
            ['lego', 'kids', 'LEGO Qış kəndi dəsti', 'Hissələri tamdır, təlimatı var. Yeni il bəzəyi kimi də olur.', 85, 'like_new', false, 'baku', 'Nəsimi', $a],

            // Books
            ['books', 'books', 'Köhnə kitab kolleksiyası, 40 kitab', 'Müxtəlif janrda, oxunmuş amma səliqəlidir. Topdan satılır.', 60, 'good', true, 'baku', 'Nəsimi', $a],
            ['bookshelf', 'books', 'Kitab rəfi, 5 rəfli', 'Taxta, möhkəmdir. Söküb aparmaq mümkündür.', 80, 'good', true, 'baku', 'Yasamal', $a],

            // Sports
            ['ebike', 'sports', 'Elektrik velosiped, ağ', 'Batareya yaxşı saxlayır, şəhər və gəzinti üçün. Şarj cihazı ilə.', 650, 'good', true, 'baku', 'Səbail', $a],
            ['treadmill', 'sports', 'Qaçış zolağı', 'Elektrik, maili tənzimlənir. Evdə az işlənib.', 300, 'good', true, 'sumqayit', null, $a],
            ['dumbbells', 'sports', 'Hantel dəsti, 2 x 10 kq', 'Rezin örtüklü, qoruyucu. Ev idmanı üçün.', 50, 'good', true, 'ganja', null, $a],
            ['ball', 'sports', 'Futbol topu (yeni)', 'Peşəkar ölçü 5, qutusunda. Hədiyyə kimi də uyğundur.', 15, 'new', false, 'baku', 'Yasamal', $a],

            // Home & garden
            ['lamp', 'home-garden', 'Sarı döşəmə lampası', 'İsti işıq, qatlanan abajur. Qonaq otağı üçün.', 45, 'like_new', true, 'baku', 'Nizami', $a],
            ['monstera', 'home-garden', 'Otaq bitkisi: monstera', 'Sağlam, böyük yarpaqlı. Saksısı ilə.', 20, 'good', false, 'ganja', null, $a],
            ['gardenset', 'home-garden', 'Bağ stolu və 4 stul', 'Havaya davamlı, həyət və balkon üçün.', 140, 'good', true, 'quba', null, $a],
            ['rug', 'home-garden', 'Əl işi Azərbaycan xalçası 2x3 m', 'Yun, ənənəvi naxışlı. Ailə yadigarı, yaxşı saxlanılıb.', 520, 'good', true, 'baku', 'Səbail', 'sold'],

            // Vehicles & parts
            ['car', 'vehicles', 'Volkswagen Scirocco, 2012', 'Orijinal rəng üzərində stikerlə örtülüb. Bakıda qeydiyyatdadır, texniki baxışdan keçib.', 14500, 'good', true, 'baku', 'Xətai', $a],
            ['classic-car', 'vehicles', 'Klassik idman avtomobili, narıncı', 'Kolleksiya üçün, mühərrik işləkdir. Ciddi alıcılar üçün.', 22000, 'fair', true, 'baku', 'Səbail', $a],
            ['moped', 'vehicles', 'Retro moped', 'Yaşıl rəngli, kolleksiya modeli. İşləkdir, sənədləri var.', 900, 'fair', true, 'shaki', null, $a],
            ['scooter', 'vehicles', 'Elektrik skuter', 'Şəhər daxilində gəzmək üçün, katlanır. Foto yenilənməlidir.', 280, 'good', true, 'baku', 'Binəqədi', 'rejected'],
            ['wheels', 'vehicles', 'Yüngül lehimli disklər R17 (4 ədəd)', 'İdman dizaynı, qara rəngdə. Təkərsiz satılır.', 320, 'good', true, 'baku', 'Sabunçu', $a],
            ['battery', 'vehicles', 'Avtomobil akkumulyatoru 60 Ah', 'Bir il işlənib, tam şarj saxlayır.', 80, 'good', true, 'sumqayit', null, $a],

            // Tools
            ['drill', 'tools', 'Akkumulyatorlu drel-şurupkeçirən', 'Güclü, iki sürətli. Batareya və şarj cihazı ilə.', 95, 'good', true, 'baku', 'Binəqədi', $a],

            // Music
            ['guitar', 'music', 'Akustik gitara', 'Səsi gözəl, simləri yenidir. Qabı və kapo hədiyyə.', 160, 'good', true, 'baku', 'Nəsimi', $a],
            ['piano', 'music', 'Elektron piano 61 klavişli', 'Başlayanlar üçün, stendi ilə. Klavişlər təmizdir.', 240, 'like_new', true, 'baku', 'Xətai', $a],
            ['violin', 'music', 'Skripka, usta işi', 'Qədim görünüşlü, səsi təmiz. Yay və qutusu ilə.', 380, 'good', false, 'shaki', null, 'pending'],

            // Other
            ['coins', 'other', 'Kolleksiya sikkələri', 'Müxtəlif ölkələrdən 80 sikkə, albomda.', 50, 'good', true, 'baku', 'Səbail', $a],
            ['suitcase', 'other', 'Sürüşkən çemodan, qara', 'Dörd təkərli, kodlu kilid. Bir səfərdə işlənib.', 45, 'good', true, 'ganja', null, $a],
            ['kettle', 'other', 'Mis çaydan, uzun burunlu', 'Kafe və ev üçün, səliqəli. Dəmləmə üçün çox rahatdır.', 55, 'like_new', false, 'baku', 'Nizami', $a],
        ];
    }
}
