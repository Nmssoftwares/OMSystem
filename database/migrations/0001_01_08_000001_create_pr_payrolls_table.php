<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pr_payrolls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('payroll_month', 7)->comment('Format: YYYY-MM'); // e.g., 2026-12

            // Attendance & Rate Snapshot
            $table->decimal('total_day_units', 8, 2)->default(0.00);
            $table->decimal('daily_rate', 10, 2)->default(0.00);
            $table->decimal('gross_amount', 12, 2)->default(0.00);

            // Adjustments & Deductions
            $table->decimal('advance_deducted', 12, 2)->default(0.00);
            $table->decimal('bonus_amount', 12, 2)->default(0.00);
            $table->decimal('net_payable', 12, 2)->default(0.00);

            // Settlement Info
            $table->tinyInteger('status')->default(0)->comment('0 = Draft/Pending, 1 = Paid');
            $table->string('payment_mode', 50)->nullable()->comment('Cash, Bank Transfer, UPI, Cheque');
            $table->unsignedBigInteger('bank_account_id')->nullable()->comment('Optional link to ba_company_accounts.id');
            $table->date('paid_date')->nullable();
            $table->string('remarks', 255)->nullable();

            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'payroll_month', 'user_id'], 'pr_unique_company_month_user');

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('bank_account_id')->references('id')->on('ba_company_accounts')->nullOnDelete();
            $table->foreign('processed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pr_payrolls');
    }
};
