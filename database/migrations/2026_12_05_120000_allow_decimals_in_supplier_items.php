<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supplier item sizes, rate and amount were whole numbers, so a ₹7.50 rate or a
 * 2.5 ft size was rounded. Existing values are kept as they are (12 -> 12.00).
 * Raw SQL because doctrine/dbal isn't installed for ->change().
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE supplier_items
            MODIFY size_1 DECIMAL(10,2) NULL,
            MODIFY size_2 DECIMAL(10,2) NULL,
            MODIFY size_3 DECIMAL(12,2) NULL,
            MODIFY rate DECIMAL(10,2) NULL,
            MODIFY amount DECIMAL(12,2) NULL');
    }

    public function down(): void
    {
        // going back rounds any decimals to whole numbers
        DB::statement('ALTER TABLE supplier_items
            MODIFY size_1 INT NULL,
            MODIFY size_2 INT NULL,
            MODIFY size_3 INT NULL,
            MODIFY rate INT NULL,
            MODIFY amount INT NULL');
    }
};
