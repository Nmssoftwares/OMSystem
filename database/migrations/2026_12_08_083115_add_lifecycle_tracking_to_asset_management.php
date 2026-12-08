<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('am_assets', function (Blueprint $table) {
            $table->string('serial_number', 100)->nullable();
            $table->unsignedInteger('needs_repair_qty')->default(0);
            $table->unsignedInteger('damaged_qty')->default(0);
            $table->unsignedInteger('in_repair_qty')->default(0);
            $table->unsignedInteger('scrapped_qty')->default(0);
            $table->softDeletes();
            $table->unique(['company_id', 'serial_number']);
        });

        Schema::table('am_asset_assignments', function (Blueprint $table) {
            $table->unsignedInteger('transferred_qty')->default(0);
            $table->unsignedBigInteger('source_assignment_id')->nullable()->index();
            $table->string('handover_condition', 100)->nullable();
        });

        Schema::create('am_asset_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->foreignId('asset_id')->constrained('am_assets');
            $table->string('type', 20);
            $table->unsignedInteger('quantity');
            $table->string('vendor_name', 150);
            $table->string('vendor_contact', 150)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('repair_cost', 12, 2)->nullable();
            $table->date('opened_on');
            $table->date('expected_on')->nullable();
            $table->date('closed_on')->nullable();
            $table->date('warranty_until')->nullable();
            $table->text('notes')->nullable();
            $table->text('completion_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'asset_id', 'opened_on'], 'am_transactions_asset_date_index');
        });

        Schema::table('am_asset_logs', function (Blueprint $table) {
            $table->date('occurred_on')->nullable();
            $table->unsignedBigInteger('asset_transaction_id')->nullable()->index();
        });

        // Historic records have no per-unit diagnosis. Keep unavailable stock out of circulation.
        DB::table('am_assets')->chunkById(200, function ($assets): void {
            $issuedByAsset = DB::table('am_asset_assignments')
                ->whereIn('asset_id', $assets->pluck('id'))
                ->whereIn('status', ['issued', 'partial'])
                ->groupBy('asset_id')
                ->selectRaw('asset_id, SUM(CASE WHEN issued_qty > returned_qty + damaged_qty + lost_qty THEN CAST(issued_qty AS DECIMAL(20, 0)) - returned_qty - damaged_qty - lost_qty ELSE 0 END) AS pending_qty')
                ->pluck('pending_qty', 'asset_id');

            foreach ($assets as $asset) {
                $issued = (int) ($issuedByAsset[$asset->id] ?? 0);
                $total = max($issued, (int) $asset->total_qty);
                $available = min((int) $asset->available_qty, $total - $issued);
                $unavailable = $total - $issued - $available;

                DB::table('am_assets')->where('id', $asset->id)->update(match ($asset->condition_status) {
                    'retired' => ['available_qty' => 0, 'total_qty' => $issued, 'scrapped_qty' => $total - $issued],
                    'repair' => ['available_qty' => $unavailable > 0 ? $available : 0, 'total_qty' => $total, 'needs_repair_qty' => $unavailable > 0 ? $unavailable : $available],
                    default => ['available_qty' => $available, 'total_qty' => $total, 'damaged_qty' => $unavailable],
                });
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore a backup to roll back asset lifecycle reconciliation.');
    }
};
