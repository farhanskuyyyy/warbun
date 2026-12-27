<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('option_groups')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('configuration')->nullable();
        });

        Schema::table('refund_items', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('refund_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
        });
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('configuration'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('option_groups'));
    }
};
