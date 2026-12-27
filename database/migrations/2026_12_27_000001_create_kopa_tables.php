<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('member');
            $table->string('status', 20)->default('active')->index();
            $table->string('state', 40)->nullable();
            $table->string('area', 80)->nullable();
        });
        Schema::create('categories', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('name', 100);
            $table->string('section', 20)->index();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('listings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('category_id', 40);
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
            $table->string('title', 100);
            $table->text('description');
            $table->unsignedBigInteger('price_kobo');
            $table->string('condition', 20)->nullable();
            $table->string('state', 40);
            $table->string('area', 80);
            $table->date('available_from')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('moderation_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category_id', 'created_at']);
            $table->index(['status', 'state', 'area']);
            $table->index(['user_id', 'created_at']);
        });
        Schema::create('listing_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('listing_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('saved_listings', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('listing_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'listing_id']);
        });
        Schema::create('moderation_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['moderation_actions', 'saved_listings', 'listing_media', 'listings', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'status', 'state', 'area']));
    }
};
