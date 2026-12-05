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
        Schema::create('at_attendances', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->date('attendance_date');
            $table->unsignedTinyInteger('attendance_code')->default(1)->comment('0=Absent, 1=Present (Full Day), 2=Half Day, 3=1.5 Day (Overtime), 4=2.0 Day (Night OT), 5=2.5 Day (Extended OT)');
            $table->decimal('day_units', 3, 1)->default(1.0)->comment('Calculated working day units: 0.0, 1.0, 0.5, 1.5, 2.0, 2.5');
            $table->string('remarks', 255)->nullable();
            $table->unsignedBigInteger('marked_by')->nullable();
            $table->timestamps();

            $table->unique(
                ['company_id', 'attendance_date', 'user_id'],
                'at_att_comp_date_user_uq'
            );

            // 2. Fast user-wise date-range report / wage summary
            $table->index(
                ['company_id', 'user_id', 'attendance_date'],
                'at_att_comp_user_date_idx'
            );

            $table->index(['company_id', 'project_id', 'attendance_date'], 'at_att_comp_proj_date_idx');

            $table->foreign('user_id', 'at_att_user_fk')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('project_id', 'at_att_project_fk')
                ->references('id')
                ->on('projects')
                ->nullOnDelete();

            $table->foreign('marked_by', 'at_att_marked_by_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('at_attendances');
    }
};
