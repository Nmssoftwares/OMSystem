<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cb_bill_items', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('cs_categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cb_bill_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('category_id'));
    }
};