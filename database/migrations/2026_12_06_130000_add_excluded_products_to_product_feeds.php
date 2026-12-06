<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Products of an included category that the admin unticked: they stay out of the feed
        Schema::table('product_feeds', function (Blueprint $table) {
            $table->json('excluded_product_ids')->nullable()->after('category_ids');
        });
    }

    public function down(): void
    {
        Schema::table('product_feeds', function (Blueprint $table) {
            $table->dropColumn('excluded_product_ids');
        });
    }
};
