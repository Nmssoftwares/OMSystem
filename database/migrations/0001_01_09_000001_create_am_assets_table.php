<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('asset_name', 150);
            $table->string('asset_code', 60)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('category', 80)->nullable();
            $table->unsignedInteger('total_qty')->default(0);
            $table->unsignedInteger('available_qty')->default(0);
            $table->unsignedInteger('needs_repair_qty')->default(0);
            $table->unsignedInteger('damaged_qty')->default(0);
            $table->unsignedInteger('in_repair_qty')->default(0);
            $table->unsignedInteger('scrapped_qty')->default(0);
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->string('condition_status', 30)->default('active'); // active, repair, retired
            $table->tinyInteger('status')->default(1); // 1 = active, 0 = inactive
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->unique(['company_id', 'asset_code', 'deleted_at']);
            $table->unique(['company_id', 'serial_number', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('am_assets');
    }
};
