<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('quotations')) {
            Schema::create('quotations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->restrictOnDelete();
                $table->foreignId('project_id')->constrained()->restrictOnDelete();
                $table->foreignId('letterpad_id')->constrained('cb_letterpads')->restrictOnDelete();
                $table->string('quotation_no', 50);
                $table->date('quotation_date');
                $table->string('status', 30)->default('draft');
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('quotations', 'sr_no')) {
            Schema::table('quotations', fn (Blueprint $table) => $table->unsignedInteger('sr_no')->default(1));
        }

        if (!Schema::hasIndex('quotations', ['project_id', 'sr_no'], 'unique')) {
            // Migrations run without a session. Partition legacy data by owner and project.
            foreach (DB::table('quotations')->select('company_id', 'project_id')->distinct()->get() as $project) {
                $rows = DB::table('quotations')->where('company_id', $project->company_id)
                    ->where('project_id', $project->project_id);
                foreach ($rows->orderBy('sr_no')->orderBy('id')->pluck('id') as $index => $id) {
                    (clone $rows)->where('id', $id)->update(['sr_no' => $index + 1]);
                }
            }
            Schema::table('quotations', fn (Blueprint $table) => $table->unique(['project_id', 'sr_no']));
        }

        if (!Schema::hasTable('quotation_items')) {
            Schema::create('quotation_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quotation_id')->constrained()->restrictOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('cs_categories')->restrictOnDelete();
                $table->string('custom_category_name')->nullable();
                $table->foreignId('unit_id')->constrained('cs_units')->restrictOnDelete();
                $table->decimal('price', 15, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Keep revision identifiers and history across application rollbacks.
    }
};
