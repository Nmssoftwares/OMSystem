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
        Schema::table('at_attendances', function (Blueprint $table) {
            $table->unsignedTinyInteger('settled')
                ->default(0)
                ->after('marked_by')
                ->comment('0 = pending, 1 = complete');

            $table->index(['company_id', 'settled'], 'at_att_company_settled_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('at_attendances', function (Blueprint $table) {
            $table->dropIndex('at_att_company_settled_idx');
            $table->dropColumn('settled');
        });
    }
};
