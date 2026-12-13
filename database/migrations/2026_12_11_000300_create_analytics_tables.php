<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Append-only event tables plus a per-day roll-up.
|
| - Events are never updated, so they can be partitioned by month, archived
|   or shipped to a warehouse without touching the transactional tables.
| - seller_id is copied onto every event so seller analytics never need a join.
| - listing_daily_stats is upserted at write time, so seller dashboards read
|   a handful of rows no matter how many raw events exist.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('listing_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('visitor_hash', 16)->nullable(); // null when the visitor declined tracking
            $table->char('locale', 2)->default('az');
            $table->string('device', 8)->nullable(); // mobile | desktop
            $table->string('source', 8)->default('web'); // web | pwa
            $table->string('referrer_host', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['listing_id', 'created_at']);
            $table->index(['seller_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('listing_contacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('listing_id');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('user_id');
            $table->string('channel', 10); // call | whatsapp | email
            $table->timestamp('created_at')->useCurrent();

            $table->index(['listing_id', 'created_at']);
            $table->index(['seller_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('listing_daily_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('listing_id');
            $table->date('stat_date');
            $table->unsignedBigInteger('seller_id');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('contacts')->default(0);
            $table->unsignedInteger('saves')->default(0);

            $table->primary(['listing_id', 'stat_date']);
            $table->index(['seller_id', 'stat_date']);
            $table->index('stat_date');
        });

        Schema::create('search_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('visitor_hash', 16)->nullable();
            $table->string('query', 120)->nullable();
            $table->string('query_norm', 120)->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->unsignedSmallInteger('city_id')->nullable();
            $table->unsignedInteger('results_count')->default(0);
            $table->char('locale', 2)->default('az');
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['visitor_hash', 'created_at']);
            $table->index('query_norm');
        });

        // Personalisation profile: one row per (person, category) with a
        // decaying score. subject is "u:{user id}" or "v:{visitor hash}".
        Schema::create('interest_scores', function (Blueprint $table) {
            $table->id();
            $table->string('subject', 40);
            $table->unsignedInteger('category_id');
            $table->float('score')->default(0);
            $table->timestamp('last_event_at')->nullable();

            $table->unique(['subject', 'category_id']);
            $table->index(['subject', 'score']);
            $table->index('last_event_at');
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('type', 12); // contact | complaint | report
            $table->string('status', 12)->default('new'); // new | open | resolved | spam
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('listing_id')->nullable();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 20)->nullable();
            $table->string('subject', 160)->nullable();
            $table->text('message');
            $table->char('locale', 2)->default('az');
            $table->char('ip_hash', 16)->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['type', 'status']);
            $table->index('listing_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('interest_scores');
        Schema::dropIfExists('search_events');
        Schema::dropIfExists('listing_daily_stats');
        Schema::dropIfExists('listing_contacts');
        Schema::dropIfExists('listing_views');
    }
};
