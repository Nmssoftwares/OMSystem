<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('project_type_id')->nullable();
            $table->unsignedBigInteger('site_incharge_id')->nullable();
            $table->string('project_name');
            $table->string('project_label')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('owner_label')->nullable();
            $table->decimal('contract_value', 15, 2)->nullable();
            $table->text('project_address')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1: Active, 0: Inactive');
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('project_type_id')->references('id')->on('project_types')->onDelete('set null');
            $table->foreign('site_incharge_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
