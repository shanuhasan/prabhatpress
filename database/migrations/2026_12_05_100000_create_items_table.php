<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Particular / Items master.
 *
 * order_products.item_id links a row to the master item it was picked from.
 * order_products.particular still stores the text that was saved, so old
 * orders (and rows whose text isn't in the master) keep showing as they were.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->double('rate', 10, 2)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->integer('created_by')->nullable();
            $table->timestamps();
        });

        Schema::table('order_products', function (Blueprint $table) {
            $table->unsignedBigInteger('item_id')->nullable()->index()->after('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_products', function (Blueprint $table) {
            $table->dropIndex(['item_id']);
            $table->dropColumn('item_id');
        });

        Schema::dropIfExists('items');
    }
};
