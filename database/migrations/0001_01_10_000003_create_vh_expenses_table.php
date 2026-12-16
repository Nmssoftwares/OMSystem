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
            $table->string('category', 60)->index();
            $table->decimal('meter_reading', 12, 2)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('vendor_name', 120)->nullable();
            $table->string('bill_number', 60)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')
                ->references('id')
                ->on('vh_vehicles')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vh_expenses');
    }
};
