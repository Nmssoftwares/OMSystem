<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('petty_cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->decimal('amount', 10, 2);
            $table->unsignedBigInteger('transaction_type')->nullable()->index()->comment('References petty_cash_transaction_types.id');
            $table->enum('payment_mode', ['cash', 'bank'])->default('cash')->index();
            $table->unsignedBigInteger('bank_account_id')->nullable()->index()->comment('References ba_company_accounts.id when payment_mode is bank');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('given_by')->nullable();
            $table->date('transaction_date')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('transaction_type')->references('id')->on('petty_cash_transaction_types')->nullOnDelete();
            $table->foreign('bank_account_id')->references('id')->on('ba_company_accounts')->nullOnDelete();
            $table->foreign('given_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('petty_cash_transactions');
    }
};
