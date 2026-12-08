<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_asset_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('asset_id')->constrained('am_assets');
            $table->string('type', 20); // purchase, repair
            $table->unsignedInteger('quantity');
            $table->string('vendor_name', 150);
            $table->string('vendor_contact', 150)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('repair_cost', 12, 2)->nullable();
            $table->date('opened_on');
            $table->date('expected_on')->nullable();
            $table->date('closed_on')->nullable();
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->text('completion_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'asset_id', 'opened_on'], 'am_transactions_asset_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('am_asset_transactions');
    }
};
