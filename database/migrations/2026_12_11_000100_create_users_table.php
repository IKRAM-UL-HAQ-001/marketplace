<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Schema policy for the whole project: NO foreign key constraints.
|
| Tables reference each other through plain, indexed integer columns
| (seller_id, category_id, ...). Integrity is enforced in the application
| layer (soft deletes, status transitions, snapshot columns), which keeps
| writes cheap, makes online schema changes and sharding possible, and means
| deleting or editing a user/category never rewrites or destroys historical
| listings and analytics events.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 190)->unique();
            $table->string('phone', 20)->nullable()->unique(); // +994XXXXXXXXX
            $table->string('password');
            $table->string('role', 10)->default('buyer'); // buyer | seller
            $table->boolean('is_admin')->default(false);
            $table->string('status', 12)->default('active'); // active | suspended
            $table->unsignedSmallInteger('city_id')->nullable();
            $table->string('district', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->char('locale', 2)->default('az');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['role', 'status']);
            $table->index('city_id');
            $table->index('created_at');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
