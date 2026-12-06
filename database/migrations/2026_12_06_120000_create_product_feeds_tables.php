<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Marketing → Facebook feeds: named product lists, each with its own catalog feed link
        Schema::create('product_feeds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('in_stock_only')->default(false);
            $table->json('category_ids')->nullable(); // every published product of these categories is included too
            $table->timestamps();
        });

        Schema::create('product_feed_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_feed_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('custom_title')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['product_feed_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_feed_items');
        Schema::dropIfExists('product_feeds');
    }
};
