<?php

namespace Tests\Feature\Api\V1;

use App\Events\ConversationAccessRevoked;
use App\Events\MessagesDelivered;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use App\Notifications\MarketplaceNotification;
use App\Services\FcmPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Kreait\Firebase\Contract\Messaging;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class MarketplaceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_and_search_results_use_the_flutter_json_contract(): void
    {
        $category = Category::query()->create([
            'name' => 'Furniture',
            'slug' => 'furniture-search-test',
            'icon' => 'chair',
        ]);
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $category, [
            'title' => 'Oak study desk',
            'price' => 18000,
        ]);
        $this->createProduct($seller, $category, [
            'title' => 'Draft desk',
            'status' => 'draft',
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.parentId', null)
            ->assertJsonPath('data.0.isActive', true);

        $this->getJson('/api/v1/products/search?q=study&categoryId='.$category->id.'&maxPrice=20000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $product->id)
            ->assertJsonPath('data.0.sellerId', (string) $seller->id)
            ->assertJsonPath('data.0.images.0', 'https://images.example.test/desk.jpg');
    }

    public function test_nearby_search_uses_mysql_spherical_distance(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Nearby distance filtering is provided by MySQL spatial functions.');
        }

        $seller = User::factory()->create();
        $category = $this->createCategory();
        $nearby = $this->createProduct($seller, $category);
        $this->createProduct($seller, $category, [
            'title' => 'Far away listing',
            'city' => 'Islamabad',
            'latitude' => 33.6844,
            'longitude' => 73.0479,
        ]);

        $this->getJson('/api/v1/products/nearby?latitude=31.5204&longitude=74.3587&radiusKm=10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $nearby->id);
    }

    public function test_authenticated_sellers_can_manage_only_their_own_listings(): void
    {
        $seller = User::factory()->create();
        $otherSeller = User::factory()->create();
        $category = $this->createCategory();
        $otherProduct = $this->createProduct($otherSeller, $category);
        $subcategory = Category::query()->create([
            'name' => 'Desk Chairs',
            'slug' => 'desk-chairs-'.fake()->unique()->slug(),
            'icon' => 'chair',
            'parent_id' => $category->id,
        ]);
        $ownProduct = $this->createProduct($seller, $category, [
            'original_price' => 15000,
            'subcategory_id' => $subcategory->id,
        ]);
        $replacementCategory = $this->createCategory();

        $this->actingAs($seller)
            ->postJson('/api/v1/products', [
                'categoryId' => (string) $category->id,
                'title' => 'My listing',
                'description' => 'A useful second-hand item.',
                'price' => 1200,
                'isNegotiable' => true,
                'condition' => 'good',
                'images' => ['https://images.example.test/item.jpg'],
                'city' => 'Lahore',
                'area' => 'Gulberg',
                'latitude' => 31.5204,
                'longitude' => 74.3587,
                'sellerId' => (string) $otherSeller->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sellerId', (string) $seller->id);

        $this->putJson('/api/v1/products/'.$otherProduct->id, [
            'title' => 'Hijacked title',
        ])->assertForbidden();

        $this->putJson('/api/v1/products/'.$ownProduct->id, [
            'price' => 16000,
        ])->assertUnprocessable();

        $this->putJson('/api/v1/products/'.$ownProduct->id, [
            'category_id' => $replacementCategory->id,
            'subcategory_id' => null,
        ])->assertOk()
            ->assertJsonPath('data.categoryId', (string) $replacementCategory->id)
            ->assertJsonPath('data.subcategoryId', null);

        $this->assertDatabaseHas('products', [
            'id' => $otherProduct->id,
            'seller_id' => $otherSeller->id,
            'title' => 'Used desk',
        ]);
    }

    public function test_sellers_cannot_set_status_directly_and_new_publications_enter_moderation(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();

        $response = $this->actingAs($seller)->postJson('/api/v1/products', [
            'categoryId' => (string) $category->id,
            'title' => 'Needs review',
            'description' => 'A listing awaiting approval.',
            'price' => 1200,
            'condition' => 'good',
            'images' => ['https://images.example.test/review.jpg'],
            'city' => 'Lahore',
            'area' => 'Gulberg',
            'latitude' => 31.5204,
            'longitude' => 74.3587,
            'status' => 'active',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $productId = $response->json('data.id');
        $this->putJson('/api/v1/products/'.$productId, [
            'title' => 'Try to approve my listing',
            'status' => 'active',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'title' => 'Needs review',
            'status' => 'pending',
        ]);

        $this->postJson('/api/v1/admin/products/'.$productId.'/approve')
            ->assertForbidden();
        $this->postJson('/api/v1/admin/products/'.$productId.'/reject')
            ->assertForbidden();
    }

    public function test_only_administrators_can_approve_or_reject_pending_listings(): void
    {
        $seller = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory();
        $approved = $this->createProduct($seller, $category, ['status' => 'pending']);
        $rejected = $this->createProduct($seller, $category, [
            'title' => 'A second pending item',
            'status' => 'pending',
        ]);

        $this->actingAs($seller)
            ->postJson('/api/v1/admin/products/'.$approved->id.'/approve')
            ->assertForbidden();
        $this->postJson('/api/v1/admin/products/'.$rejected->id.'/reject')
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson('/api/v1/admin/products/'.$approved->id.'/approve')
            ->assertOk()
            ->assertJsonPath('data.status', 'active');
        $this->postJson('/api/v1/admin/products/'.$rejected->id.'/reject')
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->postJson('/api/v1/admin/products/'.$approved->id.'/approve')
            ->assertUnprocessable();
    }

    public function test_public_catalog_search_category_profile_and_detail_hide_unapproved_listings(): void
    {
        $seller = User::factory()->create();
        $category = $this->createCategory();
        $active = $this->createProduct($seller, $category, [
            'title' => 'Moderation visibility item approved',
            'status' => 'active',
        ]);
        $pending = $this->createProduct($seller, $category, [
            'title' => 'Moderation visibility item pending',
            'status' => 'pending',
        ]);
        $this->createProduct($seller, $category, [
            'title' => 'Moderation visibility item draft',
            'status' => 'draft',
        ]);
        $this->createProduct($seller, $category, [
            'title' => 'Moderation visibility item rejected',
            'status' => 'rejected',
        ]);

        $this->getJson('/api/v1/products?q=Moderation%20visibility%20item')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $active->id);
        $this->getJson('/api/v1/products/search?q=Moderation%20visibility%20item')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products/nearby?latitude=31.5204&longitude=74.3587')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/categories/'.$category->slug.'/products')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/users/'.$seller->id)
            ->assertOk()
            ->assertJsonCount(1, 'products');
        $this->getJson('/api/v1/products/'.$pending->id)
            ->assertNotFound();
        $this->getJson('/api/v1/products/'.$active->id)
            ->assertOk();
    }

    public function test_favorites_are_idempotent_and_user_scoped(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(User::factory()->create(), $this->createCategory());

        $this->actingAs($user)
            ->putJson('/api/v1/favorites/'.$product->id)
            ->assertCreated()
            ->assertJsonPath('isFavorite', true);

        $this->putJson('/api/v1/favorites/'.$product->id)->assertOk();
        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.productId', (string) $product->id);

        $this->deleteJson('/api/v1/favorites/'.$product->id)
            ->assertOk()
            ->assertJsonPath('isFavorite', false);
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_chat_broadcasts_persists_notifications_and_marks_messages_read(): void
    {
        Event::fake([MessageSent::class, MessagesDelivered::class, MessagesRead::class]);
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());

        $conversation = $this->actingAs($buyer)
            ->postJson('/api/v1/conversations', ['productId' => $product->id])
            ->assertCreated()
            ->json();

        $conversationId = $conversation['id'];
        $this->actingAs($buyer)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.1234',
                'channel_name' => 'private-conversation.'.$conversationId,
            ])
            ->assertOk();

        $sentMessage = $this->postJson('/api/v1/conversations/'.$conversationId.'/messages', [
            'content' => 'Is this still available?',
            'messageType' => 'text',
        ])->assertCreated()
            ->assertJsonPath('message.senderId', (string) $buyer->id);

        Event::assertDispatched(MessageSent::class);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $seller->id,
            'type' => MarketplaceNotification::class,
        ]);

        $this->actingAs($seller)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'message')
            ->assertJsonPath('data.0.isRead', false);

        $notificationId = $seller->notifications()->firstOrFail()->id;
        $this->postJson('/api/v1/notifications/'.$notificationId.'/read')
            ->assertOk()
            ->assertJsonPath('isRead', true);

        $messageId = $sentMessage->json('message.id');
        $this->postJson('/api/v1/conversations/'.$conversationId.'/delivered', [
            'messageIds' => [$messageId],
        ])->assertOk()
            ->assertJsonPath('messages.0.id', (string) $messageId);
        Event::assertDispatched(MessagesDelivered::class);
        $this->assertNotNull(DB::table('messages')->where('id', $messageId)->value('delivered_at'));

        $this->postJson('/api/v1/conversations/'.$conversationId.'/read')
            ->assertOk()
            ->assertJsonPath('unreadCount', 0);
        Event::assertDispatched(MessagesRead::class);
        $this->assertNotNull(
            DB::table('messages')
                ->where('conversation_id', $conversationId)
                ->where('sender_id', $buyer->id)
                ->value('read_at'),
        );
    }

    public function test_private_chat_channel_rejects_non_participants_and_blocked_users(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $outsider = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory());
        $conversation = $this->actingAs($buyer)
            ->postJson('/api/v1/conversations', ['productId' => $product->id])
            ->assertCreated()
            ->json();
        $channel = [
            'socket_id' => '1234.1234',
            'channel_name' => 'private-conversation.'.$conversation['id'],
        ];

        $this->actingAs($outsider)
            ->postJson('/broadcasting/auth', $channel)
            ->assertForbidden();

        Event::fake([ConversationAccessRevoked::class]);
        $this->actingAs($seller)
            ->postJson('/api/v1/users/'.$buyer->id.'/block')
            ->assertOk();
        Event::assertDispatched(ConversationAccessRevoked::class);
        $this->actingAs($buyer)
            ->postJson('/broadcasting/auth', $channel)
            ->assertForbidden();
    }

    public function test_image_upload_uses_configured_disk_and_returns_a_public_url(): void
    {
        Storage::fake('s3');
        config(['services.marketplace_upload_disk' => 's3']);

        $response = $this->actingAs(User::factory()->create())
            ->postJson('/api/v1/uploads/images', [
                'image' => UploadedFile::fake()->image('listing.jpg'),
            ]);

        $response->assertCreated()
            ->assertJsonStructure(['path', 'url']);
        Storage::disk('s3')->assertExists($response->json('path'));
    }

    public function test_sold_listing_reviews_update_the_seller_rating(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $product = $this->createProduct($seller, $this->createCategory(), ['status' => 'sold']);
        Conversation::query()->create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($buyer)
            ->postJson('/api/v1/users/'.$seller->id.'/reviews', [
                'productId' => $product->id,
                'rating' => 5,
                'comment' => 'Great seller.',
            ])
            ->assertCreated()
            ->assertJsonPath('rating', 5);

        $this->assertDatabaseHas('users', [
            'id' => $seller->id,
            'rating' => 5,
            'total_reviews' => 1,
        ]);
        $this->getJson('/api/v1/users/'.$seller->id.'/reviews')
            ->assertOk()
            ->assertJsonPath('data.0.reviewerName', $buyer->name);
    }

    public function test_blocks_reports_and_fcm_device_registration_are_scoped_to_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = $this->createProduct($otherUser, $this->createCategory());

        $this->actingAs($user)
            ->postJson('/api/v1/users/'.$otherUser->id.'/block')
            ->assertOk()
            ->assertJsonPath('isBlocked', true);

        $this->getJson('/api/v1/blocked-users')
            ->assertOk()
            ->assertJsonPath('data.0.userId', (string) $otherUser->id);

        $this->postJson('/api/v1/reports', [
            'productId' => $product->id,
            'reason' => 'Misleading listing',
        ])->assertCreated();

        $this->postJson('/api/v1/devices/token', [
            'token' => 'fcm-device-token',
            'platform' => 'android',
        ])->assertCreated()
            ->assertJsonPath('platform', 'android');

        $this->assertDatabaseHas('user_blocks', [
            'user_id' => $user->id,
            'blocked_user_id' => $otherUser->id,
        ]);
        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-device-token',
        ]);

        $this->deleteJson('/api/v1/devices/token', [
            'token' => 'fcm-device-token',
        ])->assertOk()
            ->assertJsonPath('removed', true);
        $this->assertDatabaseMissing('device_tokens', [
            'user_id' => $user->id,
            'token' => 'fcm-device-token',
        ]);

        $this->postJson('/api/v1/conversations', ['productId' => $product->id])
            ->assertForbidden();
    }

    public function test_fcm_delivery_logs_exception_class_without_provider_message(): void
    {
        $user = User::factory()->create();
        $user->deviceTokens()->create([
            'token' => 'fcm-device-token',
            'platform' => 'android',
        ]);
        config(['firebase.projects.app.credentials' => '/private/firebase-service-account.json']);

        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('provider-secret-marker'));
        $this->app->instance(Messaging::class, $messaging);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $this->assertSame('FCM push delivery failed.', $message);
                $this->assertSame(RuntimeException::class, $context['exception_class']);
                $this->assertArrayNotHasKey('exception', $context);

                return true;
            });

        app(FcmPushService::class)->send($user, 'New message', 'You have a message.');
    }

    public function test_filament_dashboard_is_limited_to_admin_accounts(): void
    {
        $this->get('/admin/login')->assertOk();

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get('/admin')
            ->assertForbidden();
    }

    private function createCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Furniture',
            'slug' => 'furniture-'.fake()->unique()->slug(),
            'icon' => 'chair',
        ]);
    }

    private function createProduct(User $seller, Category $category, array $overrides = []): Product
    {
        return Product::query()->create(array_merge([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'title' => 'Used desk',
            'description' => 'A good used desk.',
            'price' => 10000,
            'is_negotiable' => false,
            'condition' => 'good',
            'images' => ['https://images.example.test/desk.jpg'],
            'city' => 'Lahore',
            'area' => 'Gulberg',
            'latitude' => 31.5204,
            'longitude' => 74.3587,
            'status' => 'active',
        ], $overrides));
    }
}
