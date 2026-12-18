@extends('am.layouts.app')

@section('content')
@php
$activeLifecycleTab = old('occurred_on') !== null ? 'scrap' : 'repair';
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
         <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.history.index', $asset->id) }}">
            <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Asset History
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
            <button class="nav-link @if($activeLifecycleTab === 'repair') active @endif fw-semibold" id="tab-repair-btn" data-bs-toggle="pill" data-bs-target="#pane-repair" type="button" role="tab">
               <i class="bi bi-wrench-adjustable me-1"></i>1. Send for Repair
            </button>
         </li>
         <li class="nav-item" role="presentation">
            <button class="nav-link @if($activeLifecycleTab === 'scrap') active @endif fw-semibold" id="tab-scrap-btn" data-bs-toggle="pill" data-bs-target="#pane-scrap" type="button" role="tab">
               <i class="bi bi-trash3 me-1"></i>2. Scrap / Dispose
            </button>
         </li>
      </ul>

      <div class="tab-content">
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
                        @php $contact = $vendor->phone ?: ($vendor->email ?? ''); @endphp
                        <option value="{{ $vendor->id }}" data-contact="{{ $contact }}" @selected((string) old('vendor_id')===(string) $vendor->id)>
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

   <!-- 3. Purchases & Vendor Repairs (Clean Read / Receive View) -->
   <section class="card-soft p-3 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
         <h2 class="h6 fw-bold mb-0">Purchases &amp; Vendor Repairs</h2>
         <small class="text-muted">Manage vendor payments from the Vendors Ledger.</small>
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
                     @else
                     <span class="text-muted">-</span>
                     @endif
                  </td>
                  @endif
               </tr>
               @empty
               <tr>
                  <td colspan="{{ !$asset->trashed() ? 6 : 5 }}" class="text-center text-muted py-3">No purchases or repairs recorded yet.</td>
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

   <!-- Receive Repair Modal -->
   @if(!$asset->trashed())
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
               <div class="modal-footer bg-light">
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
      $('#lc-repair-vendor-id').on('change', function() {
         const contact = $(this).find('option:selected').data('contact') || '';
         $('#lc-repair-vendor-contact').val(contact);
      });

      function syncLifecycleBucketMax(selectSelector, qtySelector) {
         const $selected = $(selectSelector).find('option:selected');
         const text = $selected.text() || '';
         const match = text.match(/\((\d+)\s+available\)/i);
         const maxQty = match ? Math.max(1, Number(match[1])) : 1;
         const $qty = $(qtySelector);
         $qty.attr('max', maxQty);
         if (Number($qty.val() || 0) > maxQty) {
            $qty.val(maxQty);
         }
      }

      $('#lc-repair-source').on('change', function() {
         syncLifecycleBucketMax('#lc-repair-source', '#lc-repair-qty');
      });
      $('#lc-scrap-source').on('change', function() {
         syncLifecycleBucketMax('#lc-scrap-source', '#lc-scrap-qty');
      });
      syncLifecycleBucketMax('#lc-repair-source', '#lc-repair-qty');
      syncLifecycleBucketMax('#lc-scrap-source', '#lc-scrap-qty');

      $('.am-receive-repair-btn').on('click', function() {
         const form = $('#am-receive-repair-form');
         form.attr('action', $(this).data('action'));
         $('#am-receive-repair-vendor').text('Vendor: ' + $(this).data('vendor'));
         $('#am-receive-closed-on').attr('min', $(this).data('opened') || '');
         $('#am-receive-repair-cost').val('0');
         $('#am-receive-repair-modal').modal('show');
      });
   });
</script>
@endsection