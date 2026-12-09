<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_vendors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('vendor_name', 150);
            $table->string('vendor_code', 60)->nullable();
            $table->string('vendor_type', 20)->default('both'); // purchase | repair | both
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'vendor_type']);
        });

        Schema::table('am_asset_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('am_asset_transactions', 'vendor_id')) {
                $table->unsignedBigInteger('vendor_id')->nullable()->after('asset_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('am_asset_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('am_asset_transactions', 'vendor_id')) {
                $table->dropIndex(['vendor_id']);
                $table->dropColumn('vendor_id');
            }
        });

        Schema::dropIfExists('am_vendors');
    }
};
