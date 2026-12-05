<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('bank_account_id')->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->enum('type', ['credit', 'debit'])->index();
            $table->string('source_module', 50)->nullable()->index(); // opening, project_payment, petty_cash, labour_salary, transfer, manual
            $table->unsignedBigInteger('reference_id')->nullable()->index();
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2)->default(0.00);
            $table->date('transaction_date')->index();
            $table->string('payment_mode', 50)->nullable();
            $table->string('reference_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts')->onDelete('cascade');
            $table->foreign('project_id')->references('id')->on('projects')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
