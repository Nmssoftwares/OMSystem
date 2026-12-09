<?php

namespace App\Http\Controllers\Am;

use App\Http\Controllers\Controller;
use App\Models\AmAsset;
use App\Models\AmAssetAssignment;
use App\Models\AmAssetLog;
use App\Models\AmAssetTransaction;
use App\Models\AmVendor;
use App\Models\AmVendorPayment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $companyId = $request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        $vendors = AmVendor::forCompany($companyId)
            ->active()
            ->orderBy('vendor_name')
            ->get();

        $purchaseVendors = $vendors->filter(
            fn(AmVendor $v) => in_array($v->vendor_type, [AmVendor::TYPE_PURCHASE, AmVendor::TYPE_BOTH], true)
        )->values();

        $repairVendors = $vendors->filter(
            fn(AmVendor $v) => in_array($v->vendor_type, [AmVendor::TYPE_REPAIR, AmVendor::TYPE_BOTH], true)
        )->values();

        $grossPurchaseSpend = (float) $asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_PURCHASE)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_spend')
            ->value('total_spend');

        $purchaseReturnSpend = (float) $asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_PURCHASE_RETURN)
            ->selectRaw('COALESCE(SUM(quantity * COALESCE(unit_cost, 0)), 0) as total_return')
            ->value('total_return');

        $totalPurchaseSpend = max(0, round($grossPurchaseSpend - $purchaseReturnSpend, 2));

        $totalRepairSpend = (float) $asset->transactions()
            ->where('type', AmAssetTransaction::TYPE_REPAIR)
            ->whereNotNull('closed_on')
            ->sum('repair_cost');

        $totalLostQty = (int) $asset->logs()
            ->where('action_type', AmAssetLog::ACTION_LOSS)
            ->sum('qty');

        $transactions = $asset->transactions()
            ->withSum('returns as returned_qty', 'quantity')
            ->latest('opened_on')
            ->latest('id')
            ->paginate(15, ['*'], 'transactions');

        return view('am.asset-lifecycle', [
            'title' => 'AM - Asset Lifecycle',
            'asset' => $asset,
            'purchaseVendors' => $purchaseVendors,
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
        $companyId = $request->user()->company_id;
        $asset = AmAsset::withTrashed()->where('company_id', $companyId)->findOrFail($id);

        $totalLostQty = (int) $asset->logs()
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

    public function purchase(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $companyId = $request->user()->company_id;

        $receipt = $request->validate([
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'vendor_contact' => ['nullable', 'string', 'max:150'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'opened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'warranty_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opened_on'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int) $receipt['vendor_id']);
        $vendorName = $vendor->vendor_name;
        $vendorContact = ! empty($receipt['vendor_contact'])
            ? $receipt['vendor_contact']
            : ($vendor->phone ?: ($vendor->email ?? null));
        $unitCost = round((float) $receipt['unit_cost'], 2);

        DB::transaction(function () use ($request, $id, $receipt, $vendor, $vendorName, $vendorContact, $unitCost): void {
            $asset = $this->lockAsset($request->user(), $id);
            $quantity = (int) $receipt['quantity'];

            if ($asset->serial_number !== null && ($quantity !== 1 || (int) $asset->total_qty !== 0 || (int) $asset->scrapped_qty > 0 || $asset->logs()->whereIn('action_type', [AmAssetLog::ACTION_STOCK_IN, AmAssetLog::ACTION_LOSS])->exists())) {
                throw ValidationException::withMessages([
                    'quantity' => 'A serialized asset can be received once. Create a new asset for a different serial number.',
                ]);
            }

            if ($asset->transactions()
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->whereRaw('LOWER(vendor_name) = ?', [Str::lower($vendorName)])
                ->whereRaw('LOWER(invoice_number) = ?', [Str::lower($receipt['invoice_number'])])
                ->exists()
            ) {
                throw ValidationException::withMessages([
                    'invoice_number' => 'This vendor invoice has already been recorded for this asset.',
                ]);
            }

            $purchase = $asset->transactions()->create([
                ...$receipt,
                'vendor_id' => $vendor->id,
                'parent_transaction_id' => null,
                'vendor_name' => $vendorName,
                'vendor_contact' => $vendorContact,
                'unit_cost' => $unitCost,
                'type' => AmAssetTransaction::TYPE_PURCHASE,
                'company_id' => $asset->company_id,
                'created_by' => $request->user()->id,
            ]);

            $asset->total_qty = (int) $asset->total_qty + $quantity;
            $asset->available_qty = (int) $asset->available_qty + $quantity;
            $asset->purchase_cost = $purchase->unit_cost;
            $asset->updateConditionFromStock();
            $asset->save();

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_STOCK_IN,
                $quantity,
                $receipt['opened_on'],
                'Purchase received from ' . $vendorName . ' (invoice ' . $receipt['invoice_number'] . ')',
                $purchase->id
            );
        }, 3);

        return $this->respondAfterAction($request, $id, 'Purchase received and stock updated.');
    }

    public function updatePurchase(Request $request, int $id, int $transaction): RedirectResponse|JsonResponse
    {
        $companyId = $request->user()->company_id;

        $validated = $request->validate([
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $id, $transaction, $validated, $companyId): void {
            $asset = $this->lockAsset($request->user(), $id);

            /** @var AmAssetTransaction $purchase */
            $purchase = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->lockForUpdate()
                ->findOrFail($transaction);

            $returnedQty = (int) $purchase->returns()->sum('quantity');
            $within7Days = $purchase->created_at && $purchase->created_at->gt(now()->subDays(7));
            $hasIssuedStock = (int) $asset->issued_qty > 0;

            if (! $within7Days || $hasIssuedStock || $returnedQty > 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Purchase quantity, cost, and vendor can only be edited within 7 days when no stock is issued or returned.',
                ]);
            }

            if ($asset->serial_number !== null && (int) $validated['quantity'] !== 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'A serialized asset can have at most 1 unit.',
                ]);
            }

            $newQty = (int) $validated['quantity'];
            $qtyDiff = $newQty - (int) $purchase->quantity;
            $newAvailable = (int) $asset->available_qty + $qtyDiff;
            $newTotal = (int) $asset->total_qty + $qtyDiff;

            if ($newAvailable < 0 || $newTotal < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Cannot reduce purchase quantity below currently available stock.',
                ]);
            }

            $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int) $validated['vendor_id']);
            $newUnitCost = round((float) $validated['unit_cost'], 2);

            $purchase->update([
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'vendor_contact' => $vendor->phone ?: ($vendor->email ?? null),
                'quantity' => $newQty,
                'unit_cost' => $newUnitCost,
                'invoice_number' => $validated['invoice_number'] ?? $purchase->invoice_number,
                'notes' => $validated['notes'] ?? $purchase->notes,
            ]);

            if ($qtyDiff !== 0) {
                $asset->total_qty = $newTotal;
                $asset->available_qty = $newAvailable;
                $this->record(
                    $asset,
                    $request->user(),
                    AmAssetLog::ACTION_STOCK_ADJUSTMENT,
                    abs($qtyDiff),
                    today()->toDateString(),
                    'Purchase bill #' . $purchase->id . ' quantity adjusted by ' . ($qtyDiff > 0 ? '+' : '') . $qtyDiff . '.',
                    $purchase->id
                );
            }

            $asset->purchase_cost = $newUnitCost;
            $asset->updateConditionFromStock();
            $asset->save();
        }, 3);

        return $this->respondAfterAction($request, $id, 'Purchase bill updated.');
    }

    public function destroyPurchase(Request $request, int $id, int $transaction): RedirectResponse|JsonResponse
    {
        $companyId = $request->user()->company_id;

        DB::transaction(function () use ($request, $id, $transaction, $companyId): void {
            $asset = $this->lockAsset($request->user(), $id);

            /** @var AmAssetTransaction $purchase */
            $purchase = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->lockForUpdate()
                ->findOrFail($transaction);

            $within48Hours = $purchase->created_at && $purchase->created_at->gt(now()->subHours(48));
            $returnedQty = (int) $purchase->returns()->sum('quantity');
            $hasIssuedStock = (int) $asset->issued_qty > 0;
            $hasEnoughAvailable = (int) $asset->available_qty >= (int) $purchase->quantity;

            $hasLinkedPayment = false;
            if (class_exists(AmVendorPayment::class) && Schema::hasColumn('am_vendor_payments', 'asset_transaction_id')) {
                $hasLinkedPayment = AmVendorPayment::where('company_id', $companyId)
                    ->where('asset_transaction_id', $purchase->id)
                    ->exists();
            }

            if (! $within48Hours || $hasIssuedStock || $returnedQty > 0 || ! $hasEnoughAvailable || $hasLinkedPayment) {
                throw ValidationException::withMessages([
                    'transaction' => 'Purchase can only be reverted within 48 hours if no stock is issued, no returns/payments exist, and full quantity is available.',
                ]);
            }

            $qty = (int) $purchase->quantity;
            $asset->total_qty = max(0, (int) $asset->total_qty - $qty);
            $asset->available_qty = max(0, (int) $asset->available_qty - $qty);
            $asset->updateConditionFromStock();
            $asset->save();

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_STOCK_ADJUSTMENT,
                $qty,
                today()->toDateString(),
                'Reverted purchase bill #' . $purchase->id . ' (' . $qty . ' unit(s) from ' . $purchase->vendor_name . ').',
                null
            );

            $purchase->logs()->delete();
            $purchase->delete();
        }, 3);

        return $this->respondAfterAction($request, $id, 'Purchase reverted and stock/ledger restored.');
    }

    public function returnPurchase(Request $request, int $id, int $transaction): RedirectResponse|JsonResponse
    {
        $companyId = $request->user()->company_id;

        $validated = $request->validate([
            'return_qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'return_unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'returned_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $id, $transaction, $validated, $companyId): void {
            $asset = $this->lockAsset($request->user(), $id);

            /** @var AmAssetTransaction $purchase */
            $purchase = $asset->transactions()
                ->where('company_id', $companyId)
                ->where('type', AmAssetTransaction::TYPE_PURCHASE)
                ->lockForUpdate()
                ->findOrFail($transaction);

            $alreadyReturned = (int) $purchase->returns()->sum('quantity');
            $maxBillReturnable = max(0, (int) $purchase->quantity - $alreadyReturned);
            $returnQty = (int) $validated['return_qty'];

            if ($returnQty > $maxBillReturnable) {
                throw ValidationException::withMessages([
                    'return_qty' => "Only {$maxBillReturnable} unit(s) remain returnable on this purchase bill.",
                ]);
            }

            if ($returnQty > (int) $asset->available_qty) {
                throw ValidationException::withMessages([
                    'return_qty' => 'Insufficient available stock to return these units to vendor.',
                ]);
            }

            $returnUnitCost = round((float) $validated['return_unit_cost'], 2);

            $returnTx = $asset->transactions()->create([
                'company_id' => $companyId,
                'asset_id' => $asset->id,
                'vendor_id' => $purchase->vendor_id,
                'parent_transaction_id' => $purchase->id,
                'type' => AmAssetTransaction::TYPE_PURCHASE_RETURN,
                'quantity' => $returnQty,
                'vendor_name' => $purchase->vendor_name,
                'vendor_contact' => $purchase->vendor_contact,
                'invoice_number' => ! empty($validated['invoice_number'])
                    ? trim((string) $validated['invoice_number'])
                    : $purchase->invoice_number,
                'unit_cost' => $returnUnitCost,
                'opened_on' => $validated['returned_on'],
                'closed_on' => $validated['returned_on'],
                'notes' => $validated['notes'] ?? ('Return against purchase #' . $purchase->id . ' @ ₹' . number_format($returnUnitCost, 2)),
                'created_by' => $request->user()->id,
            ]);

            $asset->total_qty = max(0, (int) $asset->total_qty - $returnQty);
            $asset->available_qty = max(0, (int) $asset->available_qty - $returnQty);
            $asset->updateConditionFromStock();
            $asset->save();

            $this->record(
                $asset,
                $request->user(),
                AmAssetLog::ACTION_STOCK_ADJUSTMENT,
                $returnQty,
                $validated['returned_on'],
                'Returned ' . $returnQty . ' unit(s) to ' . $purchase->vendor_name . ' @ ₹' . number_format($returnUnitCost, 2) . '.',
                $returnTx->id
            );
        }, 3);

        return $this->respondAfterAction($request, $id, 'Purchase return recorded; stock and vendor ledger updated.');
    }

    public function sendForRepair(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $companyId = $request->user()->company_id;

        $repair = $request->validate([
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('am_vendors', 'id')->where(fn($q) => $q->where('company_id', $companyId)->where('status', 1)->whereNull('deleted_at')),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'source' => ['required', Rule::in(array_keys(self::StockSources))],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'vendor_contact' => ['nullable', 'string', 'max:150'],
            'opened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'expected_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:opened_on'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $vendor = AmVendor::forCompany($companyId)->active()->findOrFail((int) $repair['vendor_id']);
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
        $completion = $request->validate([
            'closed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'repair_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99', 'decimal:0,2'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'result' => ['required', Rule::in(['available_qty', 'damaged_qty'])],
        ]);

        DB::transaction(function () use ($request, $id, $repair, $completion): void {
            $asset = $this->lockAsset($request->user(), $id);
            $service = $asset->transactions()
                ->where('company_id', $asset->company_id)
                ->where('type', AmAssetTransaction::TYPE_REPAIR)
                ->lockForUpdate()
                ->findOrFail($repair);

            if ($service->closed_on || (int) $asset->in_repair_qty < (int) $service->quantity) {
                throw ValidationException::withMessages([
                    'closed_on' => 'This repair cannot be received again.',
                ]);
            }
            if ($service->opened_on->isAfter($completion['closed_on'])) {
                throw ValidationException::withMessages([
                    'closed_on' => 'The return date must be on or after the sent date.',
                ]);
            }

            $service->update(collect($completion)->except('result')->all());
            $asset->in_repair_qty = (int) $asset->in_repair_qty - (int) $service->quantity;
            $asset->{$completion['result']} = (int) $asset->{$completion['result']} + (int) $service->quantity;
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
            $quantity = (int) $scrap['quantity'];
            $this->removeFromStockBucket($asset, $scrap['source'], $quantity);
            $asset->total_qty = max(0, (int) $asset->total_qty - $quantity);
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
        return AmAsset::where('company_id', $user->company_id)->lockForUpdate()->findOrFail($id);
    }

    private function removeFromStockBucket(AmAsset $asset, string $source, int $quantity): void
    {
        if ($quantity > (int) $asset->{$source}) {
            throw ValidationException::withMessages([
                'quantity' => 'The selected stock condition does not have that many units.',
            ]);
        }

        $asset->{$source} = (int) $asset->{$source} - $quantity;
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

        return $this->redirectToAsset($id, $message);
    }

    private function redirectToAsset(int $id, string $message): RedirectResponse
    {
        return redirect()->route('am.assets.lifecycle.show', $id)->with('success', $message);
    }
}