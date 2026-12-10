<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('project_id')->index();
            $table->unsignedBigInteger('company_account_id')->nullable()->index();
            $table->unsignedBigInteger('received_by')->nullable()->index();

            $table->string('receipt_no', 60)->nullable();
            $table->date('payment_date')->index();
            $table->decimal('amount', 15, 2);
            $table->string('payment_mode', 40)->default('Bank Transfer'); // Bank Transfer, UPI, Cheque, Cash
            $table->string('reference_no', 100)->nullable(); // UTR / Cheque No / Txn ID
            $table->string('payment_type', 40)->nullable(); // Advance, Running Bill, Final, Other
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->onDelete('cascade');

            $table->foreign('project_id')
                ->references('id')
                ->on('projects')
                ->onDelete('cascade');

            $table->foreign('company_account_id')
                ->references('id')
                ->on('ba_company_accounts')
                ->onDelete('set null');

            $table->foreign('received_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_payments');
    }
};
