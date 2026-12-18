<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\AmVendor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetLifecycleController extends Controller
{
    private const StockSources = [
        'available_qty' => 'Available',
        'needs_repair_qty' => 'Needs Repair',
        'damaged_qty' => 'Damaged',
    ];

    public function show(Request $request, int $id): View
    {
        $companyId = (int)$request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        $vendors = AmVendor::forCompany($companyId)
            ->active()
            ->orderBy('vendor_name')
            ->get();

        $repairVendors = $vendors->filter(
            fn(AmVendor $v) => in_array($v->vendor_type, [AmVendor::TYPE_REPAIR, AmVendor::TYPE_BOTH], true)
        )->values();

        $grossPurchaseSpend = (float)$asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_PURCHASE)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_spend')
            ->value('total_spend');

        $purchaseReturnSpend = (float)$asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_PURCHASE_RETURN)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_return')
            ->value('total_return');

        $totalPurchaseSpend = max(0, round($grossPurchaseSpend - $purchaseReturnSpend, 2));

        $totalRepairSpend = (float)$asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNotNull('closed_on')
            ->sum('repair_cost');

        $totalLostQty = (int)$asset->logs()
            ->where('action_type', AmAssetLog::ACTION_LOSS)
            ->sum('qty');

        $transactions = $asset->transactions()
            ->latest('opened_on')
            ->latest('id')
            ->paginate(15, ['*'], 'transactions');

        return view('am.asset-lifecycle', [
            'title' => 'AM - Asset Lifecycle',
            'asset' => $asset,
            'repairVendors' => $repairVendors,
            'stockSources' => self::StockSources,
            'totalPurchaseSpend' => $totalPurchaseSpend,
            'totalRepairSpend' => $totalRepairSpend,
            'totalLostQty' => $totalLostQty,
            'transactions' => $transactions,
            'holders' => $asset->assignments()
                ->whereIn('status', [AmAssetAssignment::STATUS_ISSUED, AmAssetAssignment::STATUS_PARTIAL])
                ->with(['user', 'project'])
                ->latest('id')
                ->paginate(15, ['*'], 'holders'),
        ]);
    }

    public function data(Request $request, int $id): JsonResponse
    {
        $companyId = (int)$request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        $totalLostQty = (int)$asset->logs()
            ->where('action_type', AmAssetLog::ACTION_LOSS)
            ->sum('qty');

        $openRepairs = $asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNull('closed_on')
            ->orderBy('opened_on')
            ->orderBy('id')
            ->get()
            ->map(fn(AmAssetTransaction $repair) => [
                'id' => $repair->id,
                'vendor_id' => $repair->vendor_id,
                'vendor_name' => $repair->vendor_name,
                'vendor_contact' => $repair->vendor_contact,
                'quantity' => (int) $repair->quantity,
                'opened_on' => $repair->opened_on?->toDateString(),
                'opened_on_label' => $repair->opened_on?->format('d-M-Y'),
                'expected_on_label' => $repair->expected_on?->format('d-M-Y'),
                'notes' => $repair->notes,
                'receive_url' => route('am.assets.lifecycle.repairs.receive', [$asset->id, $repair->id]),
            ])
            ->values();

        return response()->json([
            'asset' => [
                'id' => $asset->id,
                'asset_name' => $asset->asset_name,
                'asset_code' => $asset->asset_code,
                'serial_number' => $asset->serial_number,
                'trashed' => $asset->trashed(),
                'status' => (int) $asset->status,
                'available_qty' => (int) $asset->available_qty,
                'issued_qty' => (int) $asset->issued_qty,
                'needs_repair_qty' => (int) $asset->needs_repair_qty,
                'damaged_qty' => (int) $asset->damaged_qty,
                'in_repair_qty' => (int) $asset->in_repair_qty,
                'scrapped_qty' => (int) $asset->scrapped_qty,
                'lost_qty' => $totalLostQty,
            ],
            'open_repairs' => $openRepairs,
        ]);
    }

    public function sendForRepair(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $companyId = (int)$request->user()->company_id;

        $repair = $request->validate([
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'source' => ['required', Rule::in(array_keys(self::StockSources))],
            'vendor_contact' => ['nullable', 'string', 'max:150'],
            'opened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expected_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opened_on'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int)$repair['vendor_id']);
        $vendorName = $vendor->vendor_name;
        $vendorContact = ! empty($repair['vendor_contact'])
            ? $repair['vendor_contact']
            : ($vendor->phone ?: ($vendor->email ?? null));

        DB::transaction(function () use ($request, $id, $repair, $vendor, $vendorName, $vendorContact): void {
            $asset = $this->lockAsset($request->user(), $id);
            $quantity = (int) $repair['quantity'];
            $this->removeFromStockBucket($asset, $repair['source'], $quantity);
            $asset->in_repair_qty = (int) $asset->in_repair_qty + $quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $service = $asset->transactions()->create([
                ...collect($repair)->except('source')->all(),
                'vendor_id' => $vendor->id,
                'parent_transaction_id' => null,
                'vendor_name' => $vendorName,
                'vendor_contact' => $vendorContact,
                'type' => AmAssetTransaction::TYPE_REPAIR,
                'company_id' => $asset->company_id,
                'created_by' => $request->user()->id,
            ]);

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_REPAIR_SENT,
                $quantity,
                $repair['opened_on'],
                $repair['notes'],
                $service->id
            );
        }, 3);

        return $this->respondAfterAction($request, $id, 'Vendor repair recorded. The units are out of available stock.');
    }

    public function receiveFromRepair(Request $request, int $id, int $repair): RedirectResponse|JsonResponse
    {
        $companyId = (int)$request->user()->company_id;

        $completion = $request->validate([
            'closed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'repair_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'result' => ['required', Rule::in(['available_qty', 'damaged_qty'])],
        ]);

        DB::transaction(function () use ($request, $id, $repair, $completion, $companyId): void {
            $asset = $this->lockAsset($request->user(), $id);
            $service = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_REPAIR)
                ->lockForUpdate()
                ->findOrFail($repair);

            if ($service->closed_on || (int) $asset->in_repair_qty < (int)$service->quantity) {
                throw ValidationException::withMessages([
                    'closed_on' => 'This repair cannot be received again.',
                ]);
            }
            if ($service->opened_on->isAfter($completion['closed_on'])) {
                throw ValidationException::withMessages([
                    'closed_on' => 'The return date must be on or after the sent date.',
                ]);
            }

            $service->update([
                'closed_on' => $completion['closed_on'],
                'repair_cost' => round((float) $completion['repair_cost'], 2),
                'invoice_number' => $completion['invoice_number'] ?? null,
                'completion_notes' => $completion['completion_notes'] ?? null,
            ]);

            $asset->in_repair_qty = (int) $asset->in_repair_qty - (int)$service->quantity;
            $asset->{$completion['result']} = (int)$asset->{$completion['result']} + (int)$service->quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_REPAIR_COMPLETED,
                (int) $service->quantity,
                $completion['closed_on'],
                self::StockSources[$completion['result']] . '. ' . ($completion['completion_notes'] ?? ''),
                $service->id
            );
        }, 3);

        return $this->respondAfterAction($request, $id, 'Vendor return recorded and stock updated.');
    }

    public function scrap(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $scrap = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'source' => ['required', Rule::in(array_keys(self::StockSources))],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $id, $scrap): void {
            $asset = $this->lockAsset($request->user(), $id);
            $quantity = (int)$scrap['quantity'];
            $this->removeFromStockBucket($asset, $scrap['source'], $quantity);
            $asset->total_qty = max(0, (int)$asset->total_qty - $quantity);
            $asset->scrapped_qty = (int) $asset->scrapped_qty + $quantity;
            $asset->updateConditionFromStock();
            $asset->save();

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_SCRAP,
                $quantity,
                $scrap['occurred_on'],
                $scrap['notes']
            );
        }, 3);

        return $this->respondAfterAction($request, $id, 'Scrap recorded and stock updated.');
    }

    private function lockAsset(User $user, int $id): AmAsset
    {
        return AmAsset::withTrashed()
            ->where('company_id', (int) $user->company_id)
            ->lockForUpdate()
            ->findOrFail($id);
    }

    private function removeFromStockBucket(AmAsset $asset, string $source, int $quantity): void
    {
        if ($quantity > (int) $asset->{$source}) {
            throw ValidationException::withMessages([
                'quantity' => 'The selected stock condition does not have that many units.',
            ]);
        }

        $asset->{$source} = (int)$asset->{$source} - $quantity;
    }

    private function record(AmAsset $asset, User $user, string $action, int $quantity, string $date, string $notes, ?int $transactionId = null): void
    {
        $asset->logs()->create([
            'company_id' => $asset->company_id,
            'action_type' => $action,
            'qty' => $quantity,
            'occurred_on' => $date,
            'condition_note' => Str::limit(trim($notes), 255, ''),
            'performed_by' => $user->id,
            'asset_transaction_id' => $transactionId,
        ]);
    }

    private function respondAfterAction(Request $request, int $id, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()->route('am.assets.lifecycle.show', $id)->with('success', $message);
    }
}
