<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vh_expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('vehicle_id')->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->date('expense_date')->index();
            $table->string('expense_category', 60)->index(); // Servicing | Tyre & Tube | Spare Parts | Repair | Insurance / Fitness / PUC | Rent / Hire | Other
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('vendor_name', 120)->nullable();
            $table->string('bill_no', 60)->nullable();
            $table->decimal('meter_at_service', 12, 2)->nullable();
            $table->string('payment_mode', 40)->nullable();
            $table->unsignedBigInteger('ba_company_account_id')->nullable()->index();
            $table->unsignedBigInteger('ba_transaction_id')->nullable()->index();
            $table->unsignedBigInteger('petty_cash_transaction_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('vh_vehicles')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vh_expenses');
    }
};
