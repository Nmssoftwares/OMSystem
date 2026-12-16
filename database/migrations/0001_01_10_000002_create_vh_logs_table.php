<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vh_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('vehicle_id')->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedBigInteger('driver_id')->nullable()->index();
            $table->date('log_date')->index();
            $table->decimal('opening_meter', 12, 2)->default(0);
            $table->decimal('closing_meter', 12, 2)->default(0);
            $table->decimal('meter_diff', 12, 2)->default(0);
            $table->string('fuel_type', 30)->nullable(); // Diesel | Petrol | CNG | Other
            $table->decimal('fuel_liters', 10, 2)->default(0);
            $table->decimal('fuel_rate', 10, 2)->default(0);
            $table->decimal('fuel_amount', 12, 2)->default(0);
            $table->string('payment_mode', 40)->nullable();
            $table->unsignedBigInteger('ba_company_account_id')->nullable()->index();
            $table->unsignedBigInteger('ba_transaction_id')->nullable()->index();
            $table->unsignedBigInteger('petty_cash_transaction_id')->nullable()->index();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('vh_vehicles')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vh_logs');
    }
};
