<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('vendor_id')->index();
            $table->unsignedBigInteger('asset_transaction_id')->nullable()->index();
            $table->foreignId('bank_account_id')
                ->nullable()
                ->constrained('ba_company_accounts')
                ->nullOnDelete();
            $table->foreignId('bank_transaction_id')
                ->nullable()
                ->constrained('ba_transactions')
                ->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->unsignedTinyInteger('payment_mode')
                ->default(1)
                ->comment('1 = cash, 2 = upi, 3 = bank_transfer, 4 = cheque, 5 = other');
            $table->string('reference_no', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('am_vendor_payments');
    }
};
