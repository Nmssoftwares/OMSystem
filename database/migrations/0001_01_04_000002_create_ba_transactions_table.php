<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('bank_account_id')->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->tinyInteger('type')->index()->comment('1: credit, 2: debit');
            $table->string('source_module', 50)->nullable()->index(); // opening, manual, am_vendor_payment, am_vendor_payment_reversal
            $table->unsignedBigInteger('reference_id')->nullable()->index();
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2)->default(0.00);
            $table->date('transaction_date')->index();
            $table->tinyInteger('payment_mode')->nullable()->comment('1: Cash, 2: UPI, 3: NEFT/RTGS/IMPS, 4: Cheque, 5: Bank Transfer');
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('bank_account_id')->references('id')->on('ba_company_accounts')->onDelete('cascade');
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_transactions');
    }
};
