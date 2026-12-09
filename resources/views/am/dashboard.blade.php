@extends('am.layouts.app')

@section('content')
<section class="section">
   <!-- Top Statistics Cards -->
   <div class="row g-4 mb-4">
      <!-- Total Asset Types / Stock Units -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card sales-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Total Assets &amp; Units</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-tools"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($totalUnits ?? 0) }} <small class="text-muted fw-normal fs-6">units</small></h4>
                     <span class="text-muted small pt-1">{{ number_format($totalAssetTypes ?? 0) }} asset records &middot; {{ number_format($scrappedCount ?? 0) }} units scrapped</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Available in Store / Godown -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card revenue-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Available in Store</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-box-seam-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($availableUnits ?? 0) }}</h4>
                     <span class="text-success small pt-1 fw-semibold">Ready to issue</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Currently Issued to Workers / Sites -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Issued / In Hand</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-info-subtle text-info" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-person-badge-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($issuedInHandUnits ?? 0) }}</h4>
                     <span class="text-muted small pt-1">With {{ number_format($activeHoldersCount ?? 0) }} worker(s)</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Under Repair / Attention -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card customers-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Under Repair</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-wrench-adjustable-circle-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($repairCount ?? 0) }}</h4>
                     <span class="text-muted small pt-1">At vendor &middot; {{ number_format($attentionCount ?? 0) }} awaiting inspection / repair</span>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>

   <!-- Financial Summary Strip (Purchases, Repairs & Vendor Dues) -->
   <div class="row g-3 mb-4">
      <div class="col-md-4">
         <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body py-3">
               <div class="small text-muted text-uppercase fw-bold">Total Purchase Spend</div>
               <div class="fs-5 fw-bold text-dark mt-1">&#8377;{{ number_format((float) ($totalPurchaseSpend ?? 0), 2) }}</div>
            </div>
         </div>
      </div>
      <div class="col-md-4">
         <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body py-3">
               <div class="small text-muted text-uppercase fw-bold">Completed Repair Spend</div>
               <div class="fs-5 fw-bold text-dark mt-1">&#8377;{{ number_format((float) ($totalRepairSpend ?? 0), 2) }}</div>
            </div>
         </div>
      </div>
      <div class="col-md-4">
         <div class="card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
               <div>
                  <div class="small text-danger text-uppercase fw-bold">Total Vendor Due</div>
                  <div class="fs-5 fw-bold text-danger mt-1">&#8377;{{ number_format((float) ($totalVendorDue ?? 0), 2) }}</div>
               </div>
               <a href="{{ route('am.vendors.index') }}" class="btn btn-sm btn-outline-danger">View Vendors</a>
            </div>
         </div>
      </div>
   </div>

   <!-- Recent Asset Allocations Table Preview -->
   <div class="row">
      <div class="col-12">
         <div class="card shadow-sm border-0 p-4" style="border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
               <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Asset Assignments</h5>
               <div class="d-flex flex-wrap gap-2">
                  <a href="{{ route('am.assignments.index') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                     <i class="bi bi-plus-lg me-1"></i> Issue Asset
                  </a>
                  <a href="{{ route('am.assets.index') }}" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 6px; font-weight: 600;">
                     Assets &amp; Machines
                  </a>
                  <a href="{{ route('am.vendors.index') }}" class="btn btn-sm btn-outline-success px-3" style="border-radius: 6px; font-weight: 600;">
                     Vendors
                  </a>
                  <a href="{{ route('am.logs.index') }}" class="btn btn-sm btn-outline-secondary px-3" style="border-radius: 6px; font-weight: 600;">
                     Asset Audit Logs
                  </a>
               </div>
            </div>
            <div class="table-responsive">
               <table class="table table-hover align-middle">
                  <thead class="table-light">
                     <tr>
                        <th>Asset / Machine</th>
                        <th>Worker / Mason</th>
                        <th>Project / Site</th>
                        <th>Issue Date</th>
                        <th class="text-center">Issued / Pending</th>
                        <th>Status</th>
                     </tr>
                  </thead>
                  <tbody>
                     @forelse($recentAssignments ?? [] as $item)
                     @php
                     $meta = $statusMeta[$item->status] ?? ['label' => 'Issued', 'badge' => 'primary'];
                     $fullName = trim(($item->user->first_name ?? '') . ' ' . ($item->user->last_name ?? ''));
                     @endphp
                     <tr>
                        <td>
                           <div class="fw-bold text-dark">
                              @if(!empty($item->asset->asset_code))
                              <span class="badge bg-light text-dark border me-1">{{ $item->asset->asset_code }}</span>
                              @endif
                              {{ $item->asset->asset_name ?? 'N/A' }}
                           </div>
                           @if(!empty($item->asset->serial_number))
                           <small class="text-muted d-block">Serial: {{ $item->asset->serial_number }}</small>
                           @endif
                           @if(!empty($item->asset->category))
                           <small class="text-muted">{{ $item->asset->category }}</small>
                           @endif
                        </td>
                        <td>
                           <div class="fw-semibold text-dark">{{ $fullName ?: 'N/A' }}</div>
                           @if(!empty($item->user->designation))
                           <small class="text-muted">{{ $item->user->designation }}</small>
                           @endif
                        </td>
                        <td>{{ $item->project->project_name ?? 'General / Unassigned' }}</td>
                        <td>{{ $item->issue_date ? $item->issue_date->format('d-M-Y') : '-' }}</td>
                        <td class="text-center fw-bold">
                           {{ (int) $item->issued_qty }}
                           @if($item->pending_qty > 0)
                           <small class="text-danger fw-normal">({{ $item->pending_qty }} in hand)</small>
                           @endif
                        </td>
                        <td><span class="badge bg-{{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                     </tr>
                     @empty
                     <tr>
                        <td colspan="6" class="text-center text-muted py-4">No asset assignments found yet. Start by adding assets and issuing them to workers!</td>
                     </tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </div>
   </div>

   <section class="card-soft p-3 mt-3" aria-labelledby="am-recent-activity-heading">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
         <h2 class="h6 mb-0" id="am-recent-activity-heading">Recent Lifecycle Events</h2>
         <a href="{{ route('am.logs.index') }}" class="btn btn-sm btn-outline-secondary">View Audit Logs</a>
      </div>
      <div class="table-responsive">
         <table class="table align-middle mb-0">
            <thead>
               <tr>
                  <th scope="col">Asset</th>
                  <th scope="col">Event</th>
                  <th scope="col">Units</th>
                  <th scope="col">Date</th>
               </tr>
            </thead>
            <tbody>
               @forelse($recentLogs ?? [] as $log)
               <tr>
                  <td>
                     @if($log->asset)
                     <a href="{{ route('am.assets.lifecycle.show', $log->asset_id) }}">{{ $log->asset->asset_name }}</a>
                     @else
                     Asset no longer available
                     @endif
                  </td>
                  <td>{{ \App\Models\AmAssetLog::ACTION_LABELS[$log->action_type] ?? $log->action_type }}</td>
                  <td>{{ $log->qty }}</td>
                  <td>{{ ($log->occurred_on ?? $log->created_at)?->format('d M Y') }}</td>
               </tr>
               @empty
               <tr>
                  <td colspan="4" class="text-body-secondary">No lifecycle events recorded.</td>
               </tr>
               @endforelse
            </tbody>
         </table>
      </div>
   </section>
</section>
@endsection