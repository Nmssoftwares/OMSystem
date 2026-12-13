@extends('am.layouts.app')

@section('content')
@php
$activeLifecycleTab = old('expected_on') !== null || (old('source') !== null && old('occurred_on') === null)
? 'repair'
: (old('occurred_on') !== null ? 'scrap' : 'purchase');
$hasIssuedUnits = (int) $asset->issued_qty > 0;
@endphp
<section class="section">
   <!-- Top Page Header -->
   <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
         <h1 class="view-page-title mb-1">
            <i class="bi bi-arrow-repeat text-primary me-1" aria-hidden="true"></i>
            {{ $asset->asset_name }} — Lifecycle
         </h1>
         <div class="small text-body-secondary">
            Code: <strong>{{ $asset->asset_code ?? 'N/A' }}</strong>
            @if($asset->serial_number)
            <span class="ms-2">&middot; Serial: <strong>{{ $asset->serial_number }}</strong></span>
            @endif
            @if($asset->trashed())
            <span class="badge bg-secondary ms-2">Archived</span>
            @endif
         </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
         <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
            <button type="button" class="btn" id="customExcelBtn" title="Download Excel">
               <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
               <span class="d-none d-sm-inline">Excel</span>
            </button>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.logs.export.pdf', ['asset_id' => $asset->id]) }}">
               <i class="bi bi-file-earmark-pdf text-danger me-1" aria-hidden="true"></i>History PDF
            </a>
         </div>
         <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.logs.index', ['asset_id' => $asset->id]) }}">
            <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Full History
         </a>
      </div>
   </header>

   @if(session('success'))
   <div class="alert alert-success alert-dismissible fade show" role="status">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
   </div>
   @endif

   @if($errors->any())
   <div class="alert alert-danger" role="alert">
      <div class="fw-semibold mb-1">Please check the form details:</div>
      <ul class="mb-0">
         @foreach($errors->all() as $message)
         <li>{{ $message }}</li>
         @endforeach
      </ul>
   </div>
   @endif

   <!-- 1. Quick Stock & Spend Summary -->
   <div class="card-soft p-3 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
         <h2 class="h6 fw-bold mb-0 text-uppercase text-muted">Current Stock Breakdown</h2>
         <div class="small text-body-secondary d-flex flex-wrap gap-3">
            <span>Net Purchase Spend: <strong class="text-dark">&#8377;{{ number_format((float) ($totalPurchaseSpend ?? 0), 2) }}</strong></span>
            <span>Repair Spend: <strong class="text-dark">&#8377;{{ number_format((float) ($totalRepairSpend ?? 0), 2) }}</strong></span>
         </div>
      </div>

      <div class="row g-2 text-center">
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-success-subtle bg-opacity-25">
               <div class="small text-muted">Available</div>
               <div class="fs-5 fw-bold text-success">{{ number_format($asset->status ? (int) $asset->available_qty : 0) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-primary-subtle bg-opacity-25">
               <div class="small text-muted">Issued (In Hand)</div>
               <div class="fs-5 fw-bold text-primary">{{ number_format((int) $asset->issued_qty) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-warning-subtle bg-opacity-25">
               <div class="small text-muted">Needs Repair</div>
               <div class="fs-5 fw-bold text-dark">{{ number_format((int) $asset->needs_repair_qty) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-danger-subtle bg-opacity-25">
               <div class="small text-muted">Damaged</div>
               <div class="fs-5 fw-bold text-danger">{{ number_format((int) $asset->damaged_qty) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-light">
               <div class="small text-muted">Under Repair</div>
               <div class="fs-5 fw-bold text-dark">{{ number_format((int) $asset->in_repair_qty) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-light">
               <div class="small text-muted">Scrapped</div>
               <div class="fs-5 fw-bold text-secondary">{{ number_format((int) $asset->scrapped_qty) }}</div>
            </div>
         </div>
         <div class="col-6 col-md-4 col-xl">
            <div class="p-2 rounded border bg-secondary-subtle bg-opacity-25">
               <div class="small text-muted">Lost</div>
               <div class="fs-5 fw-bold text-dark">{{ number_format((int) ($totalLostQty ?? 0)) }}</div>
            </div>
         </div>
      </div>

      @if(!$asset->status && $asset->available_qty)
      <div class="small text-warning-emphasis mt-2">
         <i class="bi bi-info-circle me-1"></i>{{ $asset->available_qty }} unit(s) are in stock but hidden from issue because asset status is Inactive.
      </div>
      @endif
   </div>

   <!-- 2. Simple Tabbed Lifecycle Actions -->
   @if(!$asset->trashed())
   <div class="card-soft p-3 mb-3">
      <ul class="nav nav-pills gap-2 mb-3" id="am-lifecycle-tabs" role="tablist">
         <li class="nav-item" role="presentation">
            <button class="nav-link @if($activeLifecycleTab === 'purchase') active @endif fw-semibold" id="tab-purchase-btn" data-bs-toggle="pill" data-bs-target="#pane-purchase" type="button" role="tab">
               <i class="bi bi-cart-plus me-1"></i>1. Record Purchase
            </button>
         </li>
         <li class="nav-item" role="presentation">
            <button class="nav-link @if($activeLifecycleTab === 'repair') active @endif fw-semibold" id="tab-repair-btn" data-bs-toggle="pill" data-bs-target="#pane-repair" type="button" role="tab">
               <i class="bi bi-wrench-adjustable me-1"></i>2. Send for Repair
            </button>
         </li>
         <li class="nav-item" role="presentation">
            <button class="nav-link @if($activeLifecycleTab === 'scrap') active @endif fw-semibold" id="tab-scrap-btn" data-bs-toggle="pill" data-bs-target="#pane-scrap" type="button" role="tab">
               <i class="bi bi-trash3 me-1"></i>3. Scrap / Dispose
            </button>
         </li>
      </ul>

      <div class="tab-content">
         <!-- Purchase Tab -->
         <div class="tab-pane fade @if($activeLifecycleTab === 'purchase') show active @endif" id="pane-purchase" role="tabpanel">
            <form method="POST" action="{{ route('am.assets.lifecycle.purchases.store', $asset->id) }}" class="row g-3">
               @csrf
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <select name="vendor_id" id="lc-purchase-vendor-id" class="form-select" required>
                        <option value="" @selected(!old('vendor_id')) disabled></option>
                        @foreach($purchaseVendors ?? [] as $vendor)
                        @php
                        $contact = $vendor->phone ?: ($vendor->email ?? '');
                        @endphp
                        <option value="{{ $vendor->id }}"
                           data-contact="{{ $contact }}"
                           @selected((string) old('vendor_id')===(string) $vendor->id)>
                           {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                        </option>
                        @endforeach
                     </select>
                     <label class="form-label-joint" for="lc-purchase-vendor-id">Purchase Vendor*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input name="invoice_number" id="lc-purchase-invoice" class="form-control" maxlength="100" value="{{ old('invoice_number') }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-purchase-invoice">Invoice / Bill Number*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input name="vendor_contact" id="lc-purchase-vendor-contact" class="form-control" maxlength="150" value="{{ old('vendor_contact') }}" placeholder=" ">
                     <label class="form-label-joint" for="lc-purchase-vendor-contact">Vendor Contact</label>
                  </div>
               </div>
               <div class="col-6 col-md-3">
                  <div class="input-floating-wrap">
                     <input type="number" name="quantity" id="lc-purchase-qty" class="form-control" min="1" max="{{ $asset->serial_number ? 1 : 100000 }}" value="{{ old('quantity', 1) }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-purchase-qty">Quantity*</label>
                  </div>
               </div>
               <div class="col-6 col-md-3">
                  <div class="input-floating-wrap">
                     <input type="number" name="unit_cost" id="lc-purchase-cost" class="form-control" min="0" step="0.01" value="{{ old('unit_cost') }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-purchase-cost">Unit Cost (&#8377;)*</label>
                  </div>
               </div>
               <div class="col-6 col-md-3">
                  <div class="input-floating-wrap">
                     <input type="date" name="opened_on" id="lc-purchase-date" class="form-control" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                     <label class="form-label-joint" for="lc-purchase-date">Purchase Date*</label>
                  </div>
               </div>
               <div class="col-6 col-md-3">
                  <div class="input-floating-wrap">
                     <input type="date" name="warranty_until" id="lc-purchase-warranty" class="form-control" value="{{ old('warranty_until') }}" placeholder=" " onkeydown="return false" onpaste="return false">
                     <label class="form-label-joint" for="lc-purchase-warranty">Warranty Until</label>
                  </div>
               </div>
               <div class="col-12">
                  <div class="input-floating-wrap">
                     <input name="notes" id="lc-purchase-notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder=" ">
                     <label class="form-label-joint" for="lc-purchase-notes">Notes</label>
                  </div>
               </div>
               <div class="col-12">
                  <button class="btn btn-primary" type="submit">
                     <i class="bi bi-check2-circle me-1"></i>Receive Stock
                  </button>
               </div>
            </form>
         </div>

         <!-- Send for Repair Tab -->
         <div class="tab-pane fade @if($activeLifecycleTab === 'repair') show active @endif" id="pane-repair" role="tabpanel">
            <form method="POST" action="{{ route('am.assets.lifecycle.repairs.store', $asset->id) }}" class="row g-3">
               @csrf
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <select name="source" id="lc-repair-source" class="form-select" required>
                        @foreach($stockSources as $column => $label)
                        <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>
                           {{ $label }} ({{ $asset->{$column} }} available)
                        </option>
                        @endforeach
                     </select>
                     <label class="form-label-joint" for="lc-repair-source">Take From Stock Bucket*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input type="number" name="quantity" id="lc-repair-qty" class="form-control" min="1" value="{{ old('quantity', 1) }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-repair-qty">Quantity to Repair*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <select name="vendor_id" id="lc-repair-vendor-id" class="form-select" required>
                        <option value="" @selected(!old('vendor_id')) disabled></option>
                        @foreach($repairVendors ?? [] as $vendor)
                        @php
                        $contact = $vendor->phone ?: ($vendor->email ?? '');
                        @endphp
                        <option value="{{ $vendor->id }}"
                           data-contact="{{ $contact }}"
                           @selected((string) old('vendor_id')===(string) $vendor->id)>
                           {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                        </option>
                        @endforeach
                     </select>
                     <label class="form-label-joint" for="lc-repair-vendor-id">Repair Vendor / Workshop*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input name="vendor_contact" id="lc-repair-vendor-contact" class="form-control" maxlength="150" value="{{ old('vendor_contact') }}" placeholder=" ">
                     <label class="form-label-joint" for="lc-repair-vendor-contact">Vendor Contact</label>
                  </div>
               </div>
               <div class="col-6 col-md-4">
                  <div class="input-floating-wrap">
                     <input type="date" name="opened_on" id="lc-repair-date" class="form-control" value="{{ old('opened_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                     <label class="form-label-joint" for="lc-repair-date">Sent Date*</label>
                  </div>
               </div>
               <div class="col-6 col-md-4">
                  <div class="input-floating-wrap">
                     <input type="date" name="expected_on" id="lc-repair-expected" class="form-control" value="{{ old('expected_on') }}" placeholder=" " onkeydown="return false" onpaste="return false">
                     <label class="form-label-joint" for="lc-repair-expected">Expected Return Date</label>
                  </div>
               </div>
               <div class="col-12">
                  <div class="input-floating-wrap">
                     <input name="notes" id="lc-repair-notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-repair-notes">Fault / Repair Work Detail*</label>
                  </div>
               </div>
               <div class="col-12">
                  <button class="btn btn-warning text-dark fw-semibold" type="submit">
                     <i class="bi bi-send me-1"></i>Send to Repair Vendor
                  </button>
               </div>
            </form>
         </div>

         <!-- Scrap Tab -->
         <div class="tab-pane fade @if($activeLifecycleTab === 'scrap') show active @endif" id="pane-scrap" role="tabpanel">
            <form method="POST" action="{{ route('am.assets.lifecycle.scrap.store', $asset->id) }}" class="row g-3">
               @csrf
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <select name="source" id="lc-scrap-source" class="form-select" required>
                        @foreach($stockSources as $column => $label)
                        <option value="{{ $column }}" @selected(old('source')===$column) @disabled(!$asset->{$column})>
                           {{ $label }} ({{ $asset->{$column} }} available)
                        </option>
                        @endforeach
                     </select>
                     <label class="form-label-joint" for="lc-scrap-source">Take From Stock Bucket*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input type="number" name="quantity" id="lc-scrap-qty" class="form-control" min="1" value="{{ old('quantity', 1) }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-scrap-qty">Quantity to Scrap*</label>
                  </div>
               </div>
               <div class="col-md-4">
                  <div class="input-floating-wrap">
                     <input type="date" name="occurred_on" id="lc-scrap-date" class="form-control" value="{{ old('occurred_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                     <label class="form-label-joint" for="lc-scrap-date">Scrap / Disposal Date*</label>
                  </div>
               </div>
               <div class="col-12">
                  <div class="input-floating-wrap">
                     <input name="notes" id="lc-scrap-notes" class="form-control" maxlength="1000" value="{{ old('notes') }}" placeholder=" " required>
                     <label class="form-label-joint" for="lc-scrap-notes">Reason for Scrap*</label>
                  </div>
               </div>
               <div class="col-12">
                  <button class="btn btn-outline-danger" type="submit">
                     <i class="bi bi-trash3 me-1"></i>Mark Units as Scrapped
                  </button>
               </div>
            </form>
         </div>
      </div>
   </div>
   @endif

   <!-- 3. Purchases, Purchase Returns & Vendor Repairs -->
   <section class="card-soft p-3 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
         <h2 class="h6 fw-bold mb-0">Purchases, Returns &amp; Vendor Repairs</h2>
         <small class="text-muted">Edit within 7 days (no issued/returned stock) &middot; Delete/Revert within 48 hours</small>
      </div>
      <div class="table-responsive">
         <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
               <tr>
                  <th>Type &amp; Date</th>
                  <th>Vendor</th>
                  <th class="text-center">Units</th>
                  <th>Invoice / Cost</th>
                  <th>Status</th>
                  @if(!$asset->trashed())
                  <th class="text-center">Action</th>
                  @endif
               </tr>
            </thead>
            <tbody>
               @forelse($transactions as $transaction)
               @php
               $isPurchase = (int) $transaction->type === \App\Models\AmAssetTransaction::TYPE_PURCHASE;
               $isReturn = (int) $transaction->type === \App\Models\AmAssetTransaction::TYPE_PURCHASE_RETURN;
               $isRepair = (int) $transaction->type === \App\Models\AmAssetTransaction::TYPE_REPAIR;

               $returnedQty = (int) ($transaction->returned_qty ?? 0);
               $returnableQty = max(0, min((int) $transaction->quantity - $returnedQty, (int) $asset->available_qty));

               $within7Days = $transaction->created_at && $transaction->created_at->gt(now()->subDays(7));
               $canEditPurchase = $isPurchase && $within7Days && ! $hasIssuedUnits && $returnedQty === 0;

               $within48Hours = $transaction->created_at && $transaction->created_at->gt(now()->subHours(48));
               $canDeletePurchase = $isPurchase && $within48Hours && ! $hasIssuedUnits && $returnedQty === 0 && (int) $asset->available_qty >= (int) $transaction->quantity;

               $badgeClass = match (true) {
               $isPurchase => 'bg-success',
               $isReturn => 'bg-info text-dark',
               default => 'bg-warning text-dark',
               };
               $typeLabel = \App\Models\AmAssetTransaction::TYPE_LABELS[(int) $transaction->type] ?? 'Transaction';
               @endphp
               <tr>
                  <td>
                     <span class="badge {{ $badgeClass }}">{{ $typeLabel }}</span>
                     <div class="small text-muted mt-1">{{ $transaction->opened_on->format('d-M-Y') }}</div>
                     @if($transaction->notes)
                     <div class="small text-body-secondary">{{ $transaction->notes }}</div>
                     @endif
                  </td>
                  <td>
                     <div class="fw-semibold">{{ $transaction->vendor_name }}</div>
                     @if($transaction->vendor_contact)
                     <small class="text-muted">{{ $transaction->vendor_contact }}</small>
                     @endif
                  </td>
                  <td class="text-center fw-bold">
                     {{ $isReturn ? '-' : '' }}{{ $transaction->quantity }}
                     @if($isPurchase && $returnedQty > 0)
                     <div class="small text-info fw-normal">Returned: {{ $returnedQty }}</div>
                     @endif
                  </td>
                  <td>
                     <div>{{ $transaction->invoice_number ?: '-' }}</div>
                     @if($transaction->unit_cost !== null)
                     <small class="text-muted">&#8377;{{ number_format((float) $transaction->unit_cost, 2) }} / unit</small>
                     @elseif($transaction->repair_cost !== null)
                     <small class="text-muted">Cost: &#8377;{{ number_format((float) $transaction->repair_cost, 2) }}</small>
                     @endif
                  </td>
                  <td>
                     @if($isPurchase)
                     <span class="badge bg-light text-dark border">Received</span>
                     @if($transaction->warranty_until)
                     <div class="small text-muted mt-1">Warranty: {{ $transaction->warranty_until->format('d-M-Y') }}</div>
                     @endif
                     @elseif($isReturn)
                     <span class="badge bg-info-subtle text-dark border">Returned to Vendor</span>
                     @elseif($transaction->closed_on)
                     <span class="badge bg-success-subtle text-success border">Returned {{ $transaction->closed_on->format('d-M-Y') }}</span>
                     @if($transaction->completion_notes)
                     <div class="small text-muted mt-1">{{ $transaction->completion_notes }}</div>
                     @endif
                     @else
                     <span class="badge bg-warning text-dark">At Vendor</span>
                     @if($transaction->expected_on)
                     <div class="small text-muted mt-1">Due: {{ $transaction->expected_on->format('d-M-Y') }}</div>
                     @endif
                     @endif
                  </td>
                  @if(!$asset->trashed())
                  <td class="text-center">
                     <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                        @if($isPurchase && $returnableQty > 0)
                        <button type="button"
                           class="btn btn-sm btn-outline-info rounded-circle am-return-purchase-btn"
                           data-action="{{ route('am.assets.lifecycle.purchases.return', [$asset->id, $transaction->id]) }}"
                           data-vendor="{{ e($transaction->vendor_name) }}"
                           data-invoice="{{ e($transaction->invoice_number ?? '') }}"
                           data-max-qty="{{ $returnableQty }}"
                           data-unit-cost="{{ $transaction->unit_cost !== null ? (float) $transaction->unit_cost : 0 }}"
                           data-opened="{{ $transaction->opened_on->toDateString() }}"
                           title="Return Purchase"
                           aria-label="Return Purchase"
                           style="width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center;">
                           <i class="bi bi-arrow-return-left fs-6 text-dark" aria-hidden="true"></i>
                        </button>
                        @endif

                        @if($canEditPurchase)
                        <button type="button"
                           class="btn btn-sm btn-outline-primary rounded-circle am-edit-purchase-btn"
                           data-action="{{ route('am.assets.lifecycle.purchases.update', [$asset->id, $transaction->id]) }}"
                           data-vendor-id="{{ $transaction->vendor_id ?? '' }}"
                           data-quantity="{{ (int) $transaction->quantity }}"
                           data-unit-cost="{{ $transaction->unit_cost !== null ? (float) $transaction->unit_cost : 0 }}"
                           data-invoice="{{ e($transaction->invoice_number ?? '') }}"
                           data-notes="{{ e($transaction->notes ?? '') }}"
                           title="Edit Purchase"
                           aria-label="Edit Purchase"
                           style="width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center;">
                           <i class="bi bi-pencil fs-6" aria-hidden="true"></i>
                        </button>
                        @endif

                        @if($canDeletePurchase)
                        <form method="POST"
                           action="{{ route('am.assets.lifecycle.purchases.destroy', [$asset->id, $transaction->id]) }}"
                           class="d-inline"
                           onsubmit="return confirm('Revert this purchase entry within 48 hours? Stock and vendor bill will be restored.');">
                           @csrf
                           @method('DELETE')
                           <button type="submit"
                              class="btn btn-sm btn-outline-danger rounded-circle"
                              title="Delete Purchase"
                              aria-label="Delete Purchase"
                              style="width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center;">
                              <i class="bi bi-trash3 fs-6" aria-hidden="true"></i>
                           </button>
                        </form>
                        @endif

                        @if($isRepair && !$transaction->closed_on)
                        <button type="button"
                           class="btn btn-sm btn-outline-primary rounded-circle am-receive-repair-btn"
                           data-action="{{ route('am.assets.lifecycle.repairs.receive', [$asset->id, $transaction->id]) }}"
                           data-vendor="{{ e($transaction->vendor_name) }}"
                           data-opened="{{ $transaction->opened_on->toDateString() }}"
                           title="Receive Repair Return"
                           aria-label="Receive Repair Return"
                           style="width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center;">
                           <i class="bi bi-wrench-adjustable-circle fs-6" aria-hidden="true"></i>
                        </button>
                        @endif

                        @if(!$returnableQty && !$canEditPurchase && !$canDeletePurchase && (!($isRepair && !$transaction->closed_on)))
                        <span class="text-muted">-</span>
                        @endif
                     </div>
                  </td>
                  @endif
               </tr>
               @empty
               <tr>
                  <td colspan="{{ !$asset->trashed() ? 6 : 5 }}" class="text-center text-muted py-3">No purchases, returns, or repairs recorded yet.</td>
               </tr>
               @endforelse
            </tbody>
         </table>
      </div>
      <div class="mt-2">
         {{ $transactions->withQueryString()->links('pagination::bootstrap-5') }}
      </div>
   </section>

   <!-- 4. Current Holders -->
   <section class="card-soft p-3">
      <h2 class="h6 fw-bold mb-3">Current Holders (With Workers / Sites)</h2>
      <div class="table-responsive">
         <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
               <tr>
                  <th>Worker / Mason</th>
                  <th>Project / Site</th>
                  <th>Issued On</th>
                  <th>Due Back</th>
                  <th class="text-center">In Hand</th>
               </tr>
            </thead>
            <tbody>
               @forelse($holders as $assignment)
               <tr>
                  <td>
                     <div class="fw-semibold">{{ $assignment->user ? trim($assignment->user->first_name.' '.$assignment->user->last_name) : 'Unknown worker' }}</div>
                     @if(!empty($assignment->user->designation))
                     <small class="text-muted">{{ $assignment->user->designation }}</small>
                     @endif
                  </td>
                  <td>{{ $assignment->project->project_name ?? 'General' }}</td>
                  <td>{{ $assignment->issue_date->format('d-M-Y') }}</td>
                  <td>{{ $assignment->expected_return_date?->format('d-M-Y') ?? '-' }}</td>
                  <td class="text-center fw-bold text-primary">{{ $assignment->pending_qty }}</td>
               </tr>
               @empty
               <tr>
                  <td colspan="5" class="text-center text-muted py-3">No units currently held by workers.</td>
               </tr>
               @endforelse
            </tbody>
         </table>
      </div>
      <div class="mt-2">
         {{ $holders->withQueryString()->links('pagination::bootstrap-5') }}
      </div>
   </section>

   <!-- Purchase Return Modal -->
   @if(!$asset->trashed())
   <div class="modal fade" id="am-return-purchase-modal" tabindex="-1" aria-labelledby="am-return-purchase-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
         <div class="modal-content border-0 shadow">
            <form method="POST" id="am-return-purchase-form">
               @csrf
               <div class="modal-header bg-light border-bottom py-3">
                  <div class="d-flex align-items-center gap-2">
                     <div class="rounded bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-arrow-return-left fs-5" aria-hidden="true"></i>
                     </div>
                     <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-return-purchase-title">Record Purchase Return</h5>
                        <small class="text-muted" id="am-return-purchase-meta"></small>
                     </div>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
               </div>
               <div class="modal-body p-3 p-md-4">
                  <div class="row g-3">
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="return_qty" id="am-return-qty" class="form-control" min="1" placeholder=" " required>
                           <label class="form-label-joint" for="am-return-qty">Return Quantity*</label>
                        </div>
                        <small class="text-muted" id="am-return-max-hint"></small>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="return_unit_cost" id="am-return-unit-cost" class="form-control" min="0" step="0.01" placeholder=" " required>
                           <label class="form-label-joint" for="am-return-unit-cost">Return Unit Cost (&#8377;)*</label>
                        </div>
                        <small class="text-muted">Default matches purchase bill; adjust if lower/higher.</small>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="date" name="returned_on" id="am-return-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                           <label class="form-label-joint" for="am-return-date">Return Date*</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="invoice_number" id="am-return-invoice" class="form-control" maxlength="100" placeholder=" ">
                           <label class="form-label-joint" for="am-return-invoice">Debit Note / Ref No.</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="notes" id="am-return-notes" class="form-control" maxlength="1000" placeholder=" ">
                           <label class="form-label-joint" for="am-return-notes">Reason / Notes</label>
                        </div>
                     </div>
                  </div>
               </div>
               <div class="modal-footer bg-light py-2">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-info text-dark fw-semibold">Save Return</button>
               </div>
            </form>
         </div>
      </div>
   </div>

   <!-- Edit Purchase (Within 7 Days) Modal -->
   <div class="modal fade" id="am-edit-purchase-modal" tabindex="-1" aria-labelledby="am-edit-purchase-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
         <div class="modal-content border-0 shadow">
            <form method="POST" id="am-edit-purchase-form">
               @csrf
               @method('PUT')
               <div class="modal-header bg-light border-bottom py-3">
                  <div class="d-flex align-items-center gap-2">
                     <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-pencil-square fs-5" aria-hidden="true"></i>
                     </div>
                     <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-edit-purchase-title">Edit Purchase Bill (7-Day Window)</h5>
                        <small class="text-muted">Update purchase details within 7 days.</small>
                     </div>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
               </div>
               <div class="modal-body p-3 p-md-4">
                  <div class="row g-3">
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <select name="vendor_id" id="am-edit-purchase-vendor-id" class="form-select" required>
                              <option value="" disabled></option>
                              @foreach($purchaseVendors ?? [] as $vendor)
                              <option value="{{ $vendor->id }}">
                                 {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                              </option>
                              @endforeach
                           </select>
                           <label class="form-label-joint" for="am-edit-purchase-vendor-id">Purchase Vendor*</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="invoice_number" id="am-edit-purchase-invoice" class="form-control" maxlength="100" placeholder=" ">
                           <label class="form-label-joint" for="am-edit-purchase-invoice">Invoice Number</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="quantity" id="am-edit-purchase-qty" class="form-control" min="1" max="{{ $asset->serial_number ? 1 : 100000 }}" placeholder=" " required>
                           <label class="form-label-joint" for="am-edit-purchase-qty">Quantity*</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="unit_cost" id="am-edit-purchase-cost" class="form-control" min="0" step="0.01" placeholder=" " required>
                           <label class="form-label-joint" for="am-edit-purchase-cost">Unit Cost (&#8377;)*</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="notes" id="am-edit-purchase-notes" class="form-control" maxlength="1000" placeholder=" ">
                           <label class="form-label-joint" for="am-edit-purchase-notes">Notes</label>
                        </div>
                     </div>
                  </div>
               </div>
               <div class="modal-footer bg-light py-2">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Update Purchase</button>
               </div>
            </form>
         </div>
      </div>
   </div>

   <!-- Receive Repair Modal -->
   <div class="modal fade" id="am-receive-repair-modal" tabindex="-1" aria-labelledby="am-receive-repair-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
         <div class="modal-content border-0 shadow">
            <form method="POST" id="am-receive-repair-form">
               @csrf
               <div class="modal-header bg-light border-bottom py-3">
                  <div class="d-flex align-items-center gap-2">
                     <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-wrench-adjustable-circle fs-5" aria-hidden="true"></i>
                     </div>
                     <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-receive-repair-title">Receive Returned Repair</h5>
                        <small class="text-muted" id="am-receive-repair-vendor"></small>
                     </div>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
               </div>
               <div class="modal-body p-3 p-md-4">
                  <div class="row g-3">
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="date" name="closed_on" id="am-receive-closed-on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                           <label class="form-label-joint" for="am-receive-closed-on">Return Date*</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="repair_cost" id="am-receive-repair-cost" class="form-control" min="0" step="0.01" value="0" placeholder=" " required>
                           <label class="form-label-joint" for="am-receive-repair-cost">Repair Cost (&#8377;)*</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <input name="invoice_number" id="am-receive-invoice" class="form-control" maxlength="100" placeholder=" ">
                           <label class="form-label-joint" for="am-receive-invoice">Invoice Number</label>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <select name="result" id="am-receive-result" class="form-select" required>
                              <option value="available_qty" selected>Repaired — Move to Available</option>
                              <option value="damaged_qty">Not Repaired — Move to Damaged</option>
                           </select>
                           <label class="form-label-joint" for="am-receive-result">Result After Repair*</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="completion_notes" id="am-receive-notes" class="form-control" maxlength="1000" placeholder=" ">
                           <label class="form-label-joint" for="am-receive-notes">Service Notes</label>
                        </div>
                     </div>
                  </div>
               </div>
               <div class="modal-footer bg-light py-2">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Save Return</button>
               </div>
            </form>
         </div>
      </div>
   </div>
   @endif
</section>
@endsection

@section('scripts')
<script>
   jQuery(function($) {
      function bindVendorContactAutoFill(selectSelector, contactSelector) {
         $(selectSelector).on('change', function() {
            const contact = $(this).find('option:selected').data('contact') || '';
            $(contactSelector).val(contact);
         });
      }

      bindVendorContactAutoFill('#lc-purchase-vendor-id', '#lc-purchase-vendor-contact');
      bindVendorContactAutoFill('#lc-repair-vendor-id', '#lc-repair-vendor-contact');

      @verbatim

      function getLocalIsoDate() {
         const now = new Date();
         const offsetMs = now.getTimezoneOffset() * 60000;
         return new Date(now.getTime() - offsetMs).toISOString().slice(0, 10);
      }

      $('.am-return-purchase-btn').on('click', function() {
         const btn = $(this);
         const maxQty = Number(btn.data('max-qty') || 1);
         const unitCost = Number(btn.data('unit-cost') || 0);
         $('#am-return-purchase-form').attr('action', btn.data('action'));
         $('#am-return-purchase-meta').text('Vendor: ' + btn.data('vendor') + (btn.data('invoice') ? ' · Bill: ' + btn.data('invoice') : ''));
         $('#am-return-qty').attr('max', maxQty).val(1);
         $('#am-return-max-hint').text('Max returnable: ' + maxQty + ' unit(s)');
         $('#am-return-unit-cost').val(unitCost.toFixed(2));
         $('#am-return-date').attr('min', btn.data('opened') || '').val(getLocalIsoDate());
         $('#am-return-invoice').val('');
         $('#am-return-notes').val('');
         $('#am-return-purchase-modal').modal('show');
      });
      @endverbatim

      $('.am-edit-purchase-btn').on('click', function() {
         const btn = $(this);
         $('#am-edit-purchase-form').attr('action', btn.data('action'));
         $('#am-edit-purchase-vendor-id').val(btn.data('vendor-id') ? String(btn.data('vendor-id')) : '');
         $('#am-edit-purchase-qty').val(Number(btn.data('quantity') || 1));
         $('#am-edit-purchase-cost').val(Number(btn.data('unit-cost') || 0).toFixed(2));
         $('#am-edit-purchase-invoice').val(btn.data('invoice') || '');
         $('#am-edit-purchase-notes').val(btn.data('notes') || '');
         $('#am-edit-purchase-modal').modal('show');
      });

      $('.am-receive-repair-btn').on('click', function() {
         const form = $('#am-receive-repair-form');
         form.attr('action', $(this).data('action'));
         $('#am-receive-repair-vendor').text('Vendor: ' + $(this).data('vendor'));
         $('#am-receive-closed-on').attr('min', $(this).data('opened') || '');
         $('#am-receive-repair-modal').modal('show');
      });
   });
</script>
@endsection