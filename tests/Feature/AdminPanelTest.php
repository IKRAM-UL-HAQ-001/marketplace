<?php

namespace Tests\Feature;

use App\Filament\Resources\Listings\ListingResource;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Listing;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, CitySeeder::class]);
    }

    public function test_only_administrators_can_open_the_panel(): void
    {
        $this->get('/admin')->assertRedirect();
        $this->actingAs(User::factory()->seller()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(['status' => 'suspended']))->get('/admin')->assertForbidden();
    }

    public function test_every_admin_page_renders(): void
    {
        if (! extension_loaded('intl')) {
            $this->markTestSkipped('Filament needs the PHP "intl" extension (sudo apt install php8.3-intl).');
        }

        $admin = User::factory()->admin()->create();
        Listing::factory()->count(3)->create(['category_id' => 1, 'city_id' => 1, 'status' => 'pending']);
        ContactMessage::query()->create(['type' => 'report', 'name' => 'X', 'email' => 'x@y.az', 'message' => 'Looks like a scam', 'listing_id' => 1]);

        foreach (['/admin', '/admin/listings', '/admin/users', '/admin/categories', '/admin/cities', '/admin/messages'] as $path) {
            $this->assertSame(200, $this->actingAs($admin)->get($path)->status(), $path);
        }
    }

    public function test_moderation_approve_publishes_and_updates_counters(): void
    {
        $listing = Listing::factory()->create(['category_id' => 1, 'city_id' => 1, 'status' => 'pending', 'published_at' => null, 'expires_at' => null]);
        $this->assertSame(0, Category::find(1)->listings_count);

        ListingResource::approve($listing);

        $listing->refresh();
        $this->assertSame('active', $listing->status);
        $this->assertNotNull($listing->published_at);
        $this->assertTrue($listing->expires_at->isFuture());
        $this->assertSame(1, Category::find(1)->listings_count);
        $this->get($listing->url())->assertOk();
    }

    public function test_expire_command_closes_old_listings(): void
    {
        $old = Listing::factory()->create(['category_id' => 1, 'city_id' => 1, 'expires_at' => now()->subMinute()]);
        $fresh = Listing::factory()->create(['category_id' => 1, 'city_id' => 1]);

        $this->artisan('listings:expire')->assertSuccessful();

        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame('active', $fresh->fresh()->status);
        $this->assertSame(1, Category::find(1)->listings_count);
    }
}
