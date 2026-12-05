<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Combo packs: a product marked as a combo has its own price, picture and stock, and lists the
 * products inside it (Admin → Products → Combo pack). Shown as Exclusive Combo Deals on the homepage.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'is_combo')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_combo')->default(false)->index();
            });
        }

        if (! Schema::hasTable('combo_items')) {
            Schema::create('combo_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('combo_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_items');
        if (Schema::hasColumn('products', 'is_combo')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['is_combo']);
                $table->dropColumn('is_combo');
            });
        }
    }
};
