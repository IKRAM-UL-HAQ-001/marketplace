<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Listing;
use App\Models\User;
use App\Services\Recommender;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, CitySeeder::class]);
        Storage::fake('public');
    }

    private function listing(array $attrs = []): Listing
    {
        return Listing::factory()->create([
            'category_id' => 1, 'city_id' => 1, 'contact_phone' => '+994551112233', 'contact_email' => 'seller@shop.az', ...$attrs,
        ]);
    }

    // -- Language ----------------------------------------------------------

    public function test_root_redirects_by_browser_language_and_cookie(): void
    {
        $this->get('/', ['Accept-Language' => 'en-US,en;q=0.9'])->assertRedirect('/en');
        $this->get('/', ['Accept-Language' => 'az,en;q=0.5'])->assertRedirect('/az');
        $this->get('/', ['Accept-Language' => 'fr'])->assertRedirect('/az');
        $this->withCookie('mp_locale', 'en')->get('/', ['Accept-Language' => 'az'])->assertRedirect('/en');
    }

    public function test_pages_render_in_both_languages(): void
    {
        foreach (['', '/listings', '/about', '/safety', '/privacy', '/terms', '/cookies', '/compliance', '/contact', '/complaint', '/login', '/register'] as $path) {
            $this->get('/az'.$path)->assertOk()->assertSee('lang="az"', false);
            $this->get('/en'.$path)->assertOk()->assertSee('lang="en"', false);
        }
        $this->get('/fr')->assertNotFound();
    }

    public function test_landing_is_translated_and_branded_from_config(): void
    {
        config(['brand.name' => 'Bazarim']);
        $this->get('/az')->assertSee('Bazarim')->assertSee('Evdə artıqdır')->assertDontSee(':brand');
        $this->get('/en')->assertSee('Your spare')->assertDontSee(':brand');
        $this->get('/en/about')->assertSee('About Bazarim');
    }

    // -- Contact gating ----------------------------------------------------

    public function test_guests_never_receive_contact_details(): void
    {
        $listing = $this->listing(['address' => 'Secret street 7']);

        $html = $this->get($listing->url())->assertOk()->getContent();

        foreach (['994551112233', '55 111 22 33', 'seller@shop.az', 'Secret street', 'tel:', 'wa.me'] as $leak) {
            $this->assertStringNotContainsString($leak, $html);
        }
        $this->assertStringContainsString(__('listings.lock_cta', [], 'az'), $html);
    }

    public function test_signed_in_members_see_contact_details(): void
    {
        $listing = $this->listing(['address' => 'Secret street 7']);

        $this->actingAs(User::factory()->create())->get($listing->url())
            ->assertOk()
            ->assertSee('+994 55 111 22 33')
            ->assertSee('seller@shop.az')
            ->assertSee('Secret street 7')
            ->assertSee('wa.me/994551112233', false);
    }

    public function test_stale_slug_redirects_to_canonical_url(): void
    {
        $listing = $this->listing(['title' => 'Real title here']);

        $this->get('/az/listings/'.$listing->id.'-old-slug')->assertRedirect($listing->url())->assertStatus(301);
    }

    public function test_hidden_listings_are_not_public(): void
    {
        foreach (['pending', 'rejected', 'removed', 'expired'] as $status) {
            $this->get($this->listing(['status' => $status])->url())->assertNotFound();
        }
        $this->get($this->listing(['expires_at' => now()->subDay()])->url())->assertNotFound();
    }

    public function test_listing_index_hides_non_live_and_supports_accent_insensitive_search(): void
    {
        $this->listing(['title' => 'Gəncə divanı', 'city_id' => 2]);
        $this->listing(['title' => 'Hidden sofa', 'status' => 'pending']);

        $this->get('/az/listings?q=gence+divani')->assertSee('Gəncə divanı')->assertDontSee('Hidden sofa');
    }

    // -- Guest limit -------------------------------------------------------

    public function test_guests_are_stopped_after_the_preview_limit_but_members_are_not(): void
    {
        config(['marketplace.per_page' => 2, 'marketplace.guest_page_limit' => 2]);
        Listing::factory()->count(7)->create(['category_id' => 1, 'city_id' => 1]);

        $this->get('/az/listings?page=1')->assertDontSee(__('listings.wall_title', [], 'az'));
        $this->get('/az/listings?page=2')->assertSee(__('listings.wall_title', [], 'az'));
        $this->get('/az/listings?page=3')->assertSee(__('listings.wall_title', [], 'az'));

        $this->actingAs(User::factory()->create())->get('/az/listings?page=3')->assertDontSee(__('listings.wall_title', [], 'az'));
    }

    // -- Accounts ----------------------------------------------------------

    public function test_register_as_seller_requires_a_phone_and_normalises_it(): void
    {
        $base = ['name' => 'Aysel M', 'email' => 'Aysel@Mail.az', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => 1, 'role' => 'seller'];

        $this->post('/az/register', $base)->assertSessionHasErrors('phone');

        $this->post('/az/register', $base + ['phone' => '050 123 45 67'])->assertRedirect('/az/dashboard/listings/create');
        $user = User::first();
        $this->assertSame('+994501234567', $user->phone);
        $this->assertSame('aysel@mail.az', $user->email);
        $this->assertTrue($user->isSeller());
        $this->assertAuthenticatedAs($user);
    }

    public function test_buyer_can_register_without_phone_and_log_in_by_phone_or_email(): void
    {
        $this->post('/en/register', ['name' => 'Bob', 'email' => 'bob@mail.az', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => 1, 'role' => 'buyer'])->assertRedirect('/en');
        $this->post('/en/logout');
        $this->assertGuest();

        User::factory()->create(['phone' => '+994771112233', 'email' => 'x@y.az', 'password' => 'secret123']);
        $this->post('/en/login', ['login' => '077 111 22 33', 'password' => 'secret123'])->assertRedirect();
        $this->assertAuthenticated();
        $this->post('/en/logout');
        $this->post('/en/login', ['login' => 'X@Y.az', 'password' => 'bad'])->assertSessionHasErrors('login');
    }

    public function test_buyers_cannot_open_the_seller_area_until_they_enable_selling(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)->get('/az/dashboard')->assertRedirect('/az/account');
        $this->actingAs($buyer)->post('/az/account/seller')->assertRedirect('/az/dashboard/listings/create');
        $this->assertTrue($buyer->fresh()->isSeller());
        $this->actingAs($buyer)->get('/az/dashboard')->assertOk();
    }

    public function test_guests_are_sent_to_the_login_of_their_language(): void
    {
        $this->get('/en/dashboard')->assertRedirect('/en/login');
        $this->get('/az/saved')->assertRedirect('/az/login');
    }

    // -- Seller flow -------------------------------------------------------

    public function test_seller_can_publish_a_listing_with_photos(): void
    {
        $seller = User::factory()->seller()->create();

        $this->actingAs($seller)->post('/az/dashboard/listings', [
            'title' => 'Boz künc divanı', 'category_id' => 5, 'city_id' => 1, 'price' => '450,50',
            'condition' => 'good', 'description' => 'Əla vəziyyətdə, iki il istifadə olunub.',
            'contact_name' => 'Aysel', 'contact_phone' => '055 111 22 33', 'has_whatsapp' => 1,
            'images' => [UploadedFile::fake()->image('a.jpg', 1800, 1200), UploadedFile::fake()->image('b.png', 600, 600)],
        ])->assertRedirect('/az/dashboard');

        $listing = Listing::firstOrFail();
        $this->assertSame('active', $listing->status);
        $this->assertSame(450.5, $listing->price);
        $this->assertSame('+994551112233', $listing->contact_phone);
        $this->assertSame(2, $listing->images_count);
        $this->assertSame('boz-kunc-divani', $listing->slug);
        $this->assertStringContainsString('boz kunc divani', $listing->search_text);
        Storage::disk('public')->assertExists($listing->cover_path);
        Storage::disk('public')->assertExists($listing->cover_thumb_path);
        $this->assertStringEndsWith('.webp', $listing->cover_path);
        $this->assertLessThanOrEqual(1600, $listing->cover_width);
        $this->assertSame(1, Category::find(5)->listings_count);
        $this->assertNotNull($listing->expires_at);
    }

    public function test_listing_needs_a_photo_and_a_valid_phone(): void
    {
        $this->actingAs(User::factory()->seller()->create())->post('/az/dashboard/listings', [
            'title' => 'Boz künc divanı', 'category_id' => 5, 'city_id' => 1, 'price' => 10, 'condition' => 'good',
            'description' => 'Əla vəziyyətdə, iki il istifadə olunub.', 'contact_name' => 'A', 'contact_phone' => '123',
        ])->assertSessionHasErrors(['images', 'contact_phone']);
    }

    public function test_approval_mode_sends_new_listings_to_review(): void
    {
        config(['marketplace.require_approval' => true]);

        $this->actingAs(User::factory()->seller()->create())->post('/az/dashboard/listings', [
            'title' => 'Some nice chair', 'category_id' => 5, 'city_id' => 1, 'price' => 10, 'condition' => 'good',
            'description' => 'A very nice chair, barely used.', 'contact_name' => 'A', 'contact_phone' => '0551112233',
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ]);

        $this->assertSame('pending', Listing::first()->status);
        Auth::logout();
        $this->get(Listing::first()->url())->assertNotFound();
    }

    public function test_only_the_owner_can_edit_sell_renew_or_delete(): void
    {
        $listing = $this->listing();
        $other = User::factory()->seller()->create();

        $this->actingAs($other)->get("/az/dashboard/listings/{$listing->id}/edit")->assertNotFound();
        $this->actingAs($other)->post("/az/dashboard/listings/{$listing->id}/sold")->assertNotFound();
        $this->actingAs($other)->delete("/az/dashboard/listings/{$listing->id}")->assertNotFound();

        $owner = User::find($listing->seller_id);
        $this->actingAs($owner)->post("/az/dashboard/listings/{$listing->id}/sold")->assertRedirect();
        $this->assertSame('sold', $listing->fresh()->status);
        $this->actingAs($owner)->delete("/az/dashboard/listings/{$listing->id}")->assertRedirect('/az/dashboard');
        $this->assertSoftDeleted($listing);
        $this->assertSame('removed', $listing->fresh()->status);
    }

    public function test_sold_listing_stays_visible_without_contact_details(): void
    {
        $listing = $this->listing(['status' => 'sold', 'sold_at' => now()]);

        $this->actingAs(User::factory()->create())->get($listing->url())
            ->assertOk()->assertSee(__('listings.sold_notice', [], 'az'))->assertDontSee('+994 55 111 22 33');
    }

    // -- Tracking ----------------------------------------------------------

    public function test_views_are_counted_once_per_visitor_window_and_not_for_the_owner_or_bots(): void
    {
        $listing = $this->listing();
        $owner = User::find($listing->seller_id);

        $this->get($listing->url());
        $this->get($listing->url()); // same visitor, inside the window
        $this->assertSame(1, $listing->fresh()->view_count);

        $this->actingAs($owner)->get($listing->url());
        $this->assertSame(1, $listing->fresh()->view_count);

        $this->actingAs(User::factory()->create())->get($listing->url());
        $this->assertSame(2, $listing->fresh()->view_count);

        // Crawlers are not counted (the header sticks to every later request in this test).
        $this->withHeader('User-Agent', 'Googlebot/2.1')->get($listing->url());
        $listing->refresh();
        $this->assertSame(2, $listing->view_count);
        $this->assertSame(2, DB::table('listing_views')->count());
        $this->assertSame(2, (int) DB::table('listing_daily_stats')->where('listing_id', $listing->id)->sum('views'));
        $this->assertSame($listing->seller_id, (int) DB::table('listing_views')->value('seller_id'));
    }

    public function test_contact_taps_and_saves_are_tracked(): void
    {
        $listing = $this->listing();
        $buyer = User::factory()->create();

        $this->actingAs($buyer)->post("/az/listings/{$listing->id}/contact", ['channel' => 'whatsapp'])->assertNoContent();
        $this->actingAs($buyer)->post("/az/listings/{$listing->id}/contact", ['channel' => 'fax'])->assertStatus(422);
        $this->assertSame(1, $listing->fresh()->contact_count);

        $this->actingAs($buyer)->postJson("/az/listings/{$listing->id}/save")->assertJson(['saved' => true]);
        $this->assertSame(1, $listing->fresh()->save_count);
        $this->actingAs($buyer)->postJson("/az/listings/{$listing->id}/save")->assertJson(['saved' => false]);
        $this->assertSame(0, $listing->fresh()->save_count);
    }

    public function test_dashboard_shows_the_sellers_numbers(): void
    {
        $listing = $this->listing(['title' => 'Counted thing']);
        $owner = User::find($listing->seller_id);

        $this->actingAs(User::factory()->create())->get($listing->url());

        $this->actingAs($owner)->get('/az/dashboard')->assertOk()->assertSee('Counted thing');
    }

    // -- Recommendations ---------------------------------------------------

    public function test_recommendations_follow_what_a_member_looked_at(): void
    {
        $viewed = $this->listing(['category_id' => 5, 'title' => 'Viewed sofa']);
        foreach (range(1, 5) as $n) {
            $this->listing(['category_id' => 5, 'title' => "Other sofa {$n}"]);
        }
        $this->listing(['category_id' => 2, 'title' => 'Unrelated phone', 'view_count' => 0]);

        $user = User::factory()->create();
        $this->actingAs($user)->get($viewed->url());
        $this->assertGreaterThan(0, DB::table('interest_scores')->where('subject', 'u:'.$user->id)->where('category_id', 5)->value('score'));

        $this->actingAs($user)->get('/az')->assertSee(__('home.for_you.title', [], 'az'));

        $request = Request::create('/az');
        $request->setUserResolver(fn () => $user);
        $picked = app(Recommender::class)->forRequest($request, 12);

        $this->assertSame('viewed', $picked['reason']);
        $this->assertCount(5, $picked['items']);
        $this->assertTrue($picked['items']->every(fn ($l) => str_starts_with($l->title, 'Other sofa')));
    }

    public function test_anonymous_visitors_are_only_profiled_after_consent(): void
    {
        $listing = $this->listing();
        $this->get($listing->url());
        $this->assertSame(0, DB::table('interest_scores')->count());

        $this->post('/consent', ['choice' => 'essential'])->assertCookie('mp_consent');
        $response = $this->post('/consent', ['choice' => 'all']);
        $response->assertCookie('mp_vid');
    }

    // -- Contact / complaints ---------------------------------------------

    public function test_complaint_about_a_listing_is_stored_as_a_report(): void
    {
        $listing = $this->listing();

        $this->post('/en/complaint', [
            'name' => 'Reporter', 'email' => 'r@mail.az', 'subject' => 'scam', 'listing' => $listing->id,
            'message' => 'This looks like a scam to me.',
        ])->assertRedirect('/en/complaint');

        $message = ContactMessage::firstOrFail();
        $this->assertSame('report', $message->type);
        $this->assertSame($listing->id, $message->listing_id);
        $this->assertSame('new', $message->status);
        $this->assertNotNull($message->ip_hash);
    }

    public function test_contact_form_validates_and_ignores_bots(): void
    {
        $this->post('/az/contact', ['name' => '', 'email' => 'nope', 'message' => 'short'])->assertSessionHasErrors(['name', 'email', 'message']);
        $this->post('/az/contact', ['name' => 'Bot', 'email' => 'b@b.az', 'message' => 'Buy cheap stuff now!!', 'website' => 'http://spam'])->assertRedirect();
        $this->assertSame(0, ContactMessage::count());

        $this->post('/az/contact', ['name' => 'Human', 'email' => 'h@h.az', 'message' => 'Hello, I have a question.']);
        $this->assertSame(1, ContactMessage::where('type', 'contact')->count());
    }

    // -- Account deletion --------------------------------------------------

    public function test_deleting_an_account_erases_personal_data_but_keeps_anonymised_listings(): void
    {
        $user = User::factory()->seller()->create(['password' => 'secret123', 'phone' => '+994501110000']);
        $listing = $this->listing(['seller_id' => $user->id]);

        $this->actingAs($user)->delete('/az/account', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($user)->delete('/az/account', ['password' => 'secret123'])->assertRedirect('/az');

        $this->assertGuest();
        $gone = User::withTrashed()->find($user->id);
        $this->assertNull($gone->phone);
        $this->assertNotNull($gone->deleted_at);
        $this->assertStringNotContainsString('@example', $gone->email);

        $row = Listing::withTrashed()->find($listing->id);
        $this->assertSame('removed', $row->status);
        $this->assertSame('', $row->contact_phone);
        $this->assertNull($row->contact_email);
    }

    // -- Removed features, SEO, PWA ---------------------------------------

    public function test_chat_and_the_old_api_are_gone(): void
    {
        foreach (['/api/v1/conversations', '/api/v1/products', '/az/messages', '/az/chat', '/broadcasting/auth'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->assertFalse(Schema::hasTable('conversations'));
        $this->assertFalse(Schema::hasTable('messages'));
    }

    public function test_database_has_no_foreign_key_constraints(): void
    {
        foreach (DB::select("select name from sqlite_master where type = 'table'") as $table) {
            $this->assertSame([], DB::select("pragma foreign_key_list('{$table->name}')"), "{$table->name} has a foreign key");
        }
    }

    public function test_sitemap_manifest_and_robots(): void
    {
        $listing = $this->listing();

        $this->get('/sitemap.xml')->assertOk()->assertSee($listing->id.'-'.$listing->slug)->assertSee('hreflang="en"', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap:');
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone')->assertJsonPath('short_name', brand());
    }

    public function test_public_pages_carry_seo_and_security_headers(): void
    {
        $listing = $this->listing();
        $response = $this->get($listing->url())->assertOk();

        $response->assertSee('rel="canonical"', false)->assertSee('hreflang="az"', false)->assertSee('hreflang="en"', false)
            ->assertSee('"@type":"Product"', false)->assertHeader('Content-Language', 'az');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }
}
