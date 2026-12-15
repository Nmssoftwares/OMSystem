<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_payment_modes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('company_account_id')->index();
            $table->string('payment_mode', 50);
            $table->timestamps();

            $table->foreign('company_account_id')
                ->references('id')
                ->on('ba_company_accounts')
                ->onDelete('cascade');

            $table->unique(['company_account_id', 'payment_mode'], 'uniq_ba_account_payment_mode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_payment_modes');
    }
};