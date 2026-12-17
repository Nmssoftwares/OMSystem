<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ba_company_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('bank_name', 150);
            $table->string('account_holder_name', 150);
            $table->string('account_number', 50);
            $table->string('ifsc_code', 30)->nullable();
            $table->string('branch_name', 150)->nullable();
            $table->tinyInteger('account_type')->nullable()->comment('1: Current, 2: Savings, 3: OD, 4: Cash');
            $table->decimal('opening_balance', 15, 2)->default(0.00);
            $table->decimal('current_balance', 15, 2)->default(0.00);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_system_default')->default(false)->comment('True for non-deletable system default cash account');
            $table->tinyInteger('status')->default(1)->comment('1: Active, 0: Inactive');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'account_number']);
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ba_company_accounts');
    }
};
