<?php

namespace Tests\Feature;

use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class AmAssetLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_issue_inspection_repair_and_scrap_keep_stock_and_history_in_sync(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN));
        $worker = $this->user(User::ROLE_USER);
        $asset = $this->asset();
        $date = today()->toDateString();
        $receipt = ['quantity' => 3, 'vendor_name' => 'Site Equipment', 'invoice_number' => 'INV-1', 'unit_cost' => '2450.50', 'opened_on' => $date, 'warranty_until' => today()->addYear()->toDateString()];

        $this->post(route('am.assets.lifecycle.purchases.store', $asset->id), $receipt)->assertSessionHasNoErrors();
        $this->post(route('am.assets.lifecycle.purchases.store', $asset->id), $receipt)->assertSessionHasErrors('invoice_number');
        $this->assertSame(3, $asset->refresh()->available_qty);

        $this->postJson(route('am.assignments.store'), ['asset_id' => $asset->id, 'user_id' => $worker->id, 'issued_qty' => 3, 'issue_date' => $date, 'handover_condition' => 'Good, tested'])->assertOk();
        $assignment = AmAssetAssignment::sole();
        $this->assertSame('Good, tested', $assignment->handover_condition);
        $this->assertSame(0, $asset->refresh()->available_qty);
        $this->postJson(route('am.assignments.return', $assignment->id), ['return_qty' => 1, 'needs_repair_qty' => 1, 'damaged_qty' => 1, 'lost_qty' => 0, 'action_date' => $date])->assertOk();
        $this->assertSame(1, $asset->refresh()->available_qty);
        $this->assertSame(1, $asset->needs_repair_qty);
        $this->assertSame(1, $asset->damaged_qty);
        $this->assertSame(0, $assignment->refresh()->pending_qty);

        $this->post(route('am.assets.lifecycle.repairs.store', $asset->id), ['quantity' => 1, 'source' => 'needs_repair_qty', 'vendor_name' => 'Site Service', 'opened_on' => $date, 'notes' => 'Replace switch'])->assertSessionHasNoErrors();
        $repair = AmAssetTransaction::where('type', AmAssetTransaction::Repair)->sole();
        $this->assertSame(1, $asset->refresh()->in_repair_qty);

        $completion = ['closed_on' => $date, 'repair_cost' => '250.00', 'result' => 'available_qty'];
        $this->post(route('am.assets.lifecycle.repairs.receive', [$asset->id, $repair->id]), $completion)->assertSessionHasNoErrors();
        $this->post(route('am.assets.lifecycle.repairs.receive', [$asset->id, $repair->id]), $completion)->assertSessionHasErrors('closed_on');
        $this->post(route('am.assets.lifecycle.scrap.store', $asset->id), ['quantity' => 1, 'source' => 'damaged_qty', 'occurred_on' => $date, 'notes' => 'Irreparable housing'])->assertSessionHasNoErrors();

        $this->assertSame(2, $asset->refresh()->total_qty);
        $this->assertSame(2, $asset->available_qty);
        $this->assertSame(0, $asset->in_repair_qty);
        $this->assertSame(1, $asset->scrapped_qty);
        $this->assertSame([
            AmAssetLog::ACTION_STOCK_IN, AmAssetLog::ACTION_ISSUE, AmAssetLog::ACTION_RETURN,
            AmAssetLog::ACTION_NEEDS_REPAIR, AmAssetLog::ACTION_DAMAGE, AmAssetLog::ACTION_REPAIR_SENT,
            AmAssetLog::ACTION_REPAIR_COMPLETED, AmAssetLog::ACTION_SCRAP,
        ], $asset->logs()->orderBy('id')->pluck('action_type')->all());

        $this->get(route('am.assets.lifecycle.show', $asset->id))->assertOk()->assertSee('INV-1')->assertSee('Current Holders');
        $this->get(route('am.index'))->assertRedirect(route('am.dashboard'));
        $this->get(route('am.dashboard'))->assertOk()->assertSee('Recent Lifecycle Events');
        foreach (['assets', 'assignments', 'logs'] as $page) {
            $this->get(route("am.{$page}.index"))->assertOk()->assertSee('data-am-table-toolbar', false);
            $this->getJson(route("am.{$page}.datatable"))->assertOk()->assertJsonStructure(['data']);
            $this->get(route("am.{$page}.export.pdf"))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
    }

    public function test_transfer_and_void_preserve_the_original_custody_records(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN));
        $firstWorker = $this->user(User::ROLE_USER);
        $secondWorker = $this->user(User::ROLE_USER);
        $asset = $this->asset(2);
        $date = today()->toDateString();

        $this->postJson(route('am.assignments.store'), ['asset_id' => $asset->id, 'user_id' => $firstWorker->id, 'issued_qty' => 2, 'issue_date' => $date])->assertOk();
        $original = AmAssetAssignment::sole();
        $this->postJson(route('am.assignments.transfer', $original->id), ['to_user_id' => $secondWorker->id, 'transfer_qty' => 1, 'transfer_date' => $date])->assertOk();
        $this->assertSame(1, $original->refresh()->pending_qty);
        $this->postJson(route('am.assignments.transfer', $original->id), ['to_user_id' => $secondWorker->id, 'transfer_qty' => 1, 'transfer_date' => $date])->assertOk();
        $this->assertSame(AmAssetAssignment::STATUS_TRANSFERRED, $original->refresh()->status);
        $this->assertSame(2, $original->issued_qty);
        $this->assertSame(0, $original->pending_qty);
        $this->assertSame(0, $asset->refresh()->available_qty);

        $receiving = AmAssetAssignment::where('source_assignment_id', $original->id)->firstOrFail();
        $this->deleteJson(route('am.assignments.destroy', $receiving->id))->assertOk();
        $this->deleteJson(route('am.assignments.destroy', $receiving->id))->assertUnprocessable();
        $this->assertSame(AmAssetAssignment::STATUS_VOIDED, $receiving->refresh()->status);
        $this->assertSame(1, $asset->refresh()->available_qty);
    }

    public function test_serialized_stock_and_company_boundaries_are_enforced(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN));
        $asset = $this->asset(serial: 'drill-123');
        $date = today()->toDateString();
        $receipt = ['quantity' => 2, 'vendor_name' => 'Site Equipment', 'invoice_number' => 'SER-1', 'unit_cost' => '10', 'opened_on' => $date];
        $this->post(route('am.assets.lifecycle.purchases.store', $asset->id), $receipt)->assertSessionHasErrors('quantity');
        $receipt['quantity'] = 1;
        $this->post(route('am.assets.lifecycle.purchases.store', $asset->id), $receipt)->assertSessionHasNoErrors();
        $this->deleteJson(route('am.assets.destroy', $asset->id))->assertUnprocessable();
        $this->post(route('am.assets.lifecycle.scrap.store', $asset->id), ['quantity' => 1, 'source' => 'available_qty', 'occurred_on' => $date, 'notes' => 'Disposed'])->assertSessionHasNoErrors();
        $this->deleteJson(route('am.assets.destroy', $asset->id))->assertOk();
        $this->get(route('am.assets.lifecycle.show', $asset->id))->assertOk()->assertSee('Archived');

        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN, 2));
        $this->get(route('am.assets.lifecycle.show', $asset->id))->assertNotFound();
        $this->post(route('am.assets.lifecycle.purchases.store', $asset->id), $receipt)->assertNotFound();
        $this->assertSame('DRILL-123', AmAsset::withTrashed()->findOrFail($asset->id)->serial_number);
    }

    public function test_issue_and_repair_requests_cannot_take_more_units_than_the_available_balance(): void
    {
        $this->actingAs($this->user(User::ROLE_SUPER_ADMIN));
        $asset = $this->asset(1);
        $worker = $this->user(User::ROLE_USER);
        $date = today()->toDateString();

        $this->postJson(route('am.assignments.store'), [
            'asset_id' => $asset->id, 'user_id' => $worker->id, 'issued_qty' => 2, 'issue_date' => $date,
        ])->assertUnprocessable();
        $this->post(route('am.assets.lifecycle.repairs.store', $asset->id), [
            'quantity' => 2, 'source' => 'available_qty', 'vendor_name' => 'Site Service', 'opened_on' => $date, 'notes' => 'Inspection',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, $asset->refresh()->available_qty);
        $this->assertSame(0, $asset->in_repair_qty);
        $this->assertDatabaseEmpty('am_asset_assignments');
        $this->assertDatabaseEmpty('am_asset_transactions');
    }

    private function asset(int $quantity = 0, ?string $serial = null): AmAsset
    {
        $this->postJson(route('am.assets.store'), [
            'asset_name' => 'Site Drill', 'serial_number' => $serial,
            'total_qty' => $quantity, 'condition_status' => AmAsset::CONDITION_ACTIVE, 'status' => 1,
        ])->assertOk();

        return AmAsset::latest('id')->firstOrFail();
    }

    private function user(int $role, int $companyId = 1): User
    {
        $attributes = User::factory()->raw();
        $user = new User;
        $user->forceFill(Arr::except($attributes, ['name']) + [
            'first_name' => 'Site', 'last_name' => 'Worker', 'company_id' => $companyId, 'role' => $role, 'status' => 1,
        ])->save();

        return $user;
    }
}
