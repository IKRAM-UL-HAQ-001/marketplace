<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable()->unique();
            $table->string('avatar')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('area', 120)->nullable();
            $table->string('role', 16)->default('both');
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('total_reviews')->default(0);
            $table->boolean('is_verified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn([
                'phone',
                'avatar',
                'city',
                'area',
                'role',
                'rating',
                'total_reviews',
                'is_verified',
            ]);
        });
    }
};
