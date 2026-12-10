<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_user_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->tinyInteger('submission_type')->default(3)->comment('1: bank, 2: upi, 3: both');
            $table->string('account_holder_name')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('ifsc_code', 11)->nullable();
            $table->string('branch_name')->nullable();
            $table->string('upi_number', 15)->nullable();
            $table->string('upi_id')->nullable();
            $table->string('bank_proof')->nullable();
            $table->tinyInteger('is_verified')->default(0)->comment('0: Unverified, 1: Verified');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_user_accounts');
    }
};
