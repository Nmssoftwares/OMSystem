<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('petty_cash_transactions', function (Blueprint $table) {
            $table->unsignedTinyInteger('settled')
                ->default(0)
                ->after('transaction_date')
                ->comment('0 = pending, 1 = complete');

            $table->index(['company_id', 'settled'], 'pct_company_settled_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('petty_cash_transactions', function (Blueprint $table) {
            $table->dropIndex('pct_company_settled_idx');
            $table->dropColumn('settled');
        });
    }
};
