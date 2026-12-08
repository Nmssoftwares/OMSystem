<?php

namespace Database\Seeders;

use App\Models\AmAsset;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AmAssetTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') || ! ($company = Company::first())) {
            return;
        }

        DB::transaction(function () use ($company): void {
            $asset = AmAsset::firstOrCreate(
                ['company_id' => $company->id, 'asset_code' => 'DEMO-DRILL'],
                ['asset_name' => 'Demo Drill', 'total_qty' => 1, 'available_qty' => 1, 'purchase_cost' => 1500],
            );

            if (! $asset->wasRecentlyCreated) {
                return;
            }

            $purchase = AmAssetTransaction::factory()->create(['company_id' => $company->id, 'asset_id' => $asset->id]);
            $asset->logs()->create([
                'company_id' => $company->id,
                'asset_transaction_id' => $purchase->id,
                'action_type' => AmAssetLog::ACTION_STOCK_IN,
                'occurred_on' => $purchase->opened_on,
                'qty' => $purchase->quantity,
                'condition_note' => 'Demo purchase',
            ]);
        });
    }
}
