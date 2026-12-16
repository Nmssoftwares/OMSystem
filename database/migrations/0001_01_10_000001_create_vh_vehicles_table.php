<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vh_vehicles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('vehicle_number', 50);
            $table->string('vehicle_type', 60);
            $table->string('make_model', 100)->nullable();
            $table->string('ownership_type', 20)->default('owned'); // owned | rented
            $table->decimal('rent_amount', 12, 2)->nullable();
            $table->string('rent_cycle', 20)->nullable(); // daily | monthly
            $table->string('vendor_name', 120)->nullable();
            $table->string('meter_type', 10)->default('km'); // km | hrs
            $table->decimal('opening_meter', 12, 2)->default(0);
            $table->decimal('current_meter', 12, 2)->default(0);
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedBigInteger('assigned_driver_id')->nullable()->index();
            $table->string('rc_number', 60)->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('fitness_expiry')->nullable();
            $table->date('puc_expiry')->nullable();
            $table->tinyInteger('status')->default(1)->index(); // 1 = Active, 0 = Inactive
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'vehicle_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vh_vehicles');
    }
};
