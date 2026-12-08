<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_asset_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('asset_id')->index();
            $table->unsignedBigInteger('assignment_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedBigInteger('asset_transaction_id')->nullable()->index();
            $table->string('action_type', 30); // stock_in, issue, return, damage, loss, transfer, etc.
            $table->unsignedInteger('qty')->default(1);
            $table->date('occurred_on')->nullable();
            $table->string('condition_note', 255)->nullable();
            $table->unsignedBigInteger('performed_by')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'action_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('am_asset_logs');
    }
};
