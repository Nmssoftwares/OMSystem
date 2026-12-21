<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cb_bills', function (Blueprint $table) {
            // Null distinguishes a new draft from a saved, deliberately empty sheet.
            $table->decimal('total_amount', 18, 2)->nullable();
        });

        foreach (['cb_bill_items', 'cb_bill_extras'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('bill_id')->constrained('cb_bills')->cascadeOnDelete();
                $table->unsignedInteger('position');
                $table->string('description', 1000)->nullable();
                if ($name === 'cb_bill_items') {
                    $table->string('type', 16);
                    $table->decimal('length', 18, 6)->nullable();
                    $table->decimal('width', 18, 6)->nullable();
                    $table->decimal('nung', 18, 6)->nullable();
                    $table->decimal('total', 24, 6)->default(0);
                } else {
                    $table->decimal('qty', 18, 6)->nullable();
                }
                $table->decimal('rate', 18, 6)->nullable();
                $table->decimal('amount', 18, 2)->default(0);
                $table->unique(['company_id', 'bill_id', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cb_bill_extras');
        Schema::dropIfExists('cb_bill_items');
        Schema::table('cb_bills', fn (Blueprint $table) => $table->dropColumn('total_amount'));
    }
};
