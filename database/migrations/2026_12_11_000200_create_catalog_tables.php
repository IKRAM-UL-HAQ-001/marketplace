<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_id')->nullable()->index();
            $table->string('slug', 80)->unique();
            $table->string('name_az', 120);
            $table->string('name_en', 120);
            $table->string('icon', 32)->default('tag');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('listings_count')->default(0); // denormalised, active listings only
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('slug', 80)->unique();
            $table->string('name_az', 120);
            $table->string('name_en', 120);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('listings_count')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->unsignedInteger('category_id');
            $table->unsignedSmallInteger('city_id');

            $table->string('title', 160);
            $table->string('slug', 190);
            $table->text('description');
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('AZN');
            $table->boolean('is_negotiable')->default(false);
            $table->string('condition', 12);
            $table->string('district', 120)->nullable();

            // Snapshot of the contact details at publish time. The listing
            // keeps working (and keeps its history) even if the seller later
            // edits their profile or deletes their account.
            $table->string('contact_name', 120);
            $table->string('contact_phone', 20);
            $table->string('contact_email', 190)->nullable();
            $table->boolean('has_whatsapp')->default(true);
            $table->string('address', 255)->nullable();

            // Denormalised cover image so list pages never touch listing_images.
            $table->string('cover_path')->nullable();
            $table->string('cover_thumb_path')->nullable();
            $table->unsignedSmallInteger('cover_width')->nullable();
            $table->unsignedSmallInteger('cover_height')->nullable();
            $table->unsignedTinyInteger('images_count')->default(0);

            $table->string('status', 12)->default('draft'); // draft pending active sold rejected expired removed
            $table->string('rejection_reason', 255)->nullable();
            $table->text('search_text')->nullable(); // accent-folded haystack for search

            // Counters are denormalised for cheap reads; the event tables stay
            // the source of truth for analytics.
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('contact_count')->default(0);
            $table->unsignedInteger('save_count')->default(0);
            $table->unsignedSmallInteger('renew_count')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at'], 'listings_feed_idx');
            $table->index(['status', 'category_id', 'published_at'], 'listings_category_idx');
            $table->index(['status', 'city_id', 'published_at'], 'listings_city_idx');
            $table->index(['status', 'price'], 'listings_price_idx');
            $table->index(['status', 'view_count'], 'listings_popular_idx');
            $table->index(['status', 'expires_at'], 'listings_expiry_idx');
            $table->index(['seller_id', 'status', 'created_at'], 'listings_seller_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE listings ADD FULLTEXT listings_search_ft (search_text)');
        }

        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('listing_id');
            $table->string('path');
            $table->string('thumb_path');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['listing_id', 'sort_order']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('listing_id');
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'listing_id']);
            $table->index('listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('categories');
    }
};
