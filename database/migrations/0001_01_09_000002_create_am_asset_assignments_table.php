<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('am_asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('asset_id')->index();
            $table->unsignedBigInteger('user_id')->index(); // Labour / Mason / Staff
            $table->unsignedBigInteger('project_id')->nullable()->index(); // Site / Project
            $table->unsignedInteger('issued_qty')->default(1);
            $table->unsignedInteger('returned_qty')->default(0);
            $table->unsignedInteger('damaged_qty')->default(0);
            $table->unsignedInteger('lost_qty')->default(0);
            $table->unsignedInteger('transferred_qty')->default(0);
            $table->unsignedBigInteger('source_assignment_id')->nullable()->index();
            $table->string('handover_condition', 100)->nullable();
            $table->date('issue_date');
            $table->date('expected_return_date')->nullable();
            $table->date('closed_date')->nullable();
            $table->string('status', 30)->default('issued'); // issued, partial, returned, damaged_lost, transferred, voided
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'user_id', 'status']);
            $table->index(['company_id', 'project_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('am_asset_assignments');
    }
};
