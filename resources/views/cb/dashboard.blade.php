@extends('shared.layouts.app')

@section('styles')
<style>
   #cb-dashboard {
      --ink: #0f2a52;
      --muted: #64748b;
      --surface: #ffffff;
      --edge: rgba(15, 23, 42, 0.08);
      --tint: #f8fafc;
      --pill: #eaf1fb;
      --draft: #864b08;
      --draft-bg: #fff4dc;
   }

   [data-theme="dark"] #cb-dashboard {
      --ink: #f8fafc;
      --muted: #94a3b8;
      --surface: var(--bs-body-bg);
      --edge: rgba(255, 255, 255, 0.14);
      --tint: rgba(255, 255, 255, 0.04);
      --pill: #2c4564;
      --draft: #ffd58b;
      --draft-bg: #493719;
   }

   .cb-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 14px;
   }

   .cb-metric-card {
      background: var(--surface);
      padding: 16px 18px;
      border-radius: 14px;
      border: 1px solid var(--edge);
      border-left: 4px solid #1d3557;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      text-decoration: none;
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .cb-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .cb-metric-card[data-accent="blue"] { border-left-color: #0284c7; }
   .cb-metric-card[data-accent="green"] { border-left-color: #16a34a; }
   .cb-metric-card[data-accent="red"] { border-left-color: #dc2626; }
   .cb-metric-card[data-accent="navy"] { border-left-color: #1d3557; }

   .cb-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .cb-metric-val {
      font-size: 1.55rem;
      font-weight: 800;
      color: var(--ink);
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .cb-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .cb-card {
      background: var(--surface);
      border-radius: 14px;
      border: 1px solid var(--edge);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      padding: 18px 20px;
      height: 100%;
   }

   .cb-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--edge);
   }

   .cb-card-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: var(--ink);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .cb-chart-wrap {
      position: relative;
      height: 245px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   /* Quick Actions */
   .cb-flow {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.35rem 0.65rem;
      color: var(--muted);
      font-size: 0.74rem;
      list-style: none;
      margin: 0;
      padding: 0;
   }

   .cb-action-card {
      background: var(--surface);
      border: 1px solid var(--edge);
      border-radius: 12px;
      padding: 14px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      color: var(--ink);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
      transition: transform 0.15s ease, border-color 0.15s ease, background 0.15s ease;
   }

   .cb-action-card:hover {
      transform: translateY(-1px);
      border-color: #93c5fd;
      background: var(--tint);
      color: var(--ink);
   }

   .cb-action-card strong { display: block; font-size: 0.88rem; }
   .cb-action-card small { color: var(--muted); font-size: 0.76rem; }

   /* Recent Bills Table */
   .cb-recent {
      --bs-table-bg: transparent;
      --bs-table-color: var(--ink);
      --bs-table-border-color: var(--edge);
      --bs-table-hover-bg: var(--tint);
      --bs-table-hover-color: var(--ink);
   }

   .cb-recent th {
      background: var(--tint);
      color: var(--muted);
      font-size: 0.71rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      white-space: nowrap;
      padding: 0.7rem 1rem;
   }

   .cb-recent td { padding: 0.7rem 1rem; }

   .cb-bill {
      display: inline-block;
      padding: 0.22rem 0.65rem;
      border-radius: 99px;
      font-size: 0.78rem;
      font-weight: 700;
      background: var(--pill);
      color: var(--ink);
      text-decoration: none;
   }

   .cb-bill:hover, .cb-view:hover {
      background: #0f2a52;
      color: #fff;
   }

   .cb-status {
      display: inline-block;
      padding: 0.22rem 0.6rem;
      border-radius: 99px;
      font-size: 0.75rem;
      font-weight: 600;
      background: var(--tint);
      color: var(--muted);
   }

   .cb-draft { color: var(--draft); background: var(--draft-bg); }

   .cb-view, .cb-delete {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 30px;
      height: 30px;
      padding: 0;
      border-radius: 50%;
   }

   .cb-view { border: 1px solid var(--ink); color: var(--ink); }
   .cb-filters { flex: 0 1 22rem; min-width: 0; }
</style>
@endsection

@section('content')
@php
   $companyId = auth()->user()->company_id;
   $totalLetterpads = (int) ($metrics['Total'] ?? 0);
   $activeLetterpads = (int) ($metrics['Active'] ?? 0);
   $inactiveLetterpads = (int) ($metrics['Inactive'] ?? 0);
   $totalBills = (int) \App\Models\CbBill::where('company_id', $companyId)->count();

   $recentBills = \App\Models\CbBill::where('company_id', $companyId)
      ->withWhereHas('project', fn ($query) => $query->where('company_id', $companyId)->select('id', 'project_name'))
      ->latest('updated_at')->orderByDesc('id')->limit(5)
      ->get(['id', 'project_id', 'bill_no', 'status', 'total_amount', 'updated_at']);
@endphp

<section id="cb-dashboard"
   data-active-letterpads="{{ $activeLetterpads }}"
   data-inactive-letterpads="{{ $inactiveLetterpads }}"
   data-total-letterpads="{{ $totalLetterpads }}"
   data-total-bills="{{ $totalBills }}">

   <!-- 1. TOP METRIC CARDS (4-COLUMN BALANCED GRID) -->
   <div class="cb-metrics-grid mb-3">
      <a href="{{ route('cb.letterpads.index') }}" class="cb-metric-card" data-accent="blue">
         <div>
            <div class="cb-metric-lbl">Total Letterpads</div>
            <div class="cb-metric-val">{{ number_format($totalLetterpads) }}</div>
         </div>
         <div class="cb-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-files"></i>
         </div>
      </a>

      <a href="{{ route('cb.letterpads.index') }}" class="cb-metric-card" data-accent="green">
         <div>
            <div class="cb-metric-lbl">Active Letterpads</div>
            <div class="cb-metric-val">{{ number_format($activeLetterpads) }}</div>
         </div>
         <div class="cb-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-check-circle-fill"></i>
         </div>
      </a>

      <div class="cb-metric-card" data-accent="red">
         <div>
            <div class="cb-metric-lbl">Inactive Letterpads</div>
            <div class="cb-metric-val">{{ number_format($inactiveLetterpads) }}</div>
         </div>
         <div class="cb-metric-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-pause-circle-fill"></i>
         </div>
      </div>

      <a href="#recentBillsSection" class="cb-metric-card" data-accent="navy">
         <div>
            <div class="cb-metric-lbl">Total Bills</div>
            <div class="cb-metric-val">{{ number_format($totalBills) }}</div>
         </div>
         <div class="cb-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-receipt-cutoff"></i>
         </div>
      </a>
   </div>

   <!-- 2. ANALYTICS CHARTS ROW -->
   <div class="row g-3 mb-3">
      <div class="col-lg-6">
         <div class="cb-card">
            <div class="cb-card-header">
               <h5 class="cb-card-title">
                  <i class="bi bi-pie-chart-fill text-primary"></i>Letterpads Breakdown
               </h5>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  Total: {{ $totalLetterpads }}
               </span>
            </div>
            <div class="cb-chart-wrap">
               <canvas id="cbLetterpadsChart"></canvas>
            </div>
         </div>
      </div>

      <div class="col-lg-6">
         <div class="cb-card">
            <div class="cb-card-header">
               <h5 class="cb-card-title">
                  <i class="bi bi-bar-chart-fill text-primary"></i>Billing Overview
               </h5>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  {{ $totalLetterpads }} Letterpads / {{ $totalBills }} Bills
               </span>
            </div>
            <div class="cb-chart-wrap">
               <canvas id="cbOverviewChart"></canvas>
            </div>
         </div>
      </div>
   </div>

   <!-- 3. QUICK ACTIONS ROW -->
   <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
      <h6 class="fw-bold mb-0" style="color: var(--ink);">Quick Actions</h6>
      <ol class="cb-flow d-none d-sm-flex" aria-label="Billing workflow">
         <li><strong>1.</strong> Choose letterpad</li>
         <li><i class="bi bi-arrow-right"></i></li>
         <li><strong>2.</strong> Create bill</li>
         <li><i class="bi bi-arrow-right"></i></li>
         <li><strong>3.</strong> Review in Projects</li>
      </ol>
   </div>
   <div class="row g-3 mb-3">
      <div class="col-sm-6">
         <a class="cb-action-card" href="{{ route('cb.letterpads.index') }}">
            <div class="cb-metric-icon" style="background: #e0f2fe; color: #0284c7;">
               <i class="bi bi-file-earmark-text"></i>
            </div>
            <div>
               <strong>Manage Letterpads</strong>
               <small>Add, edit or preview letterheads</small>
            </div>
            <i class="bi bi-arrow-right ms-auto text-muted"></i>
         </a>
      </div>
      <div class="col-sm-6">
         <a class="cb-action-card" href="{{ route('cb.letterpads.index') }}">
            <div class="cb-metric-icon" style="background: #dcfce7; color: #16a34a;">
               <i class="bi bi-file-earmark-plus"></i>
            </div>
            <div>
               <strong>Create New Bill</strong>
               <small>Choose a project and letterpad</small>
            </div>
            <i class="bi bi-arrow-right ms-auto text-muted"></i>
         </a>
      </div>
   </div>

   <!-- 4. RECENT BILLS TABLE -->
   <div class="cb-card p-0 overflow-hidden" id="recentBillsSection">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 border-bottom" style="border-color: var(--edge) !important;">
         <h5 class="cb-card-title">
            <i class="bi bi-clock-history text-primary"></i>Recent Bills
         </h5>
         @if($recentBills->isNotEmpty())
            <div class="cb-filters d-flex gap-2">
               <input type="search" class="form-control form-control-sm" id="cbSearch"
                  placeholder="Search bill no. or project..." aria-label="Search bill number or project">
               <select id="cbStatus" class="form-select form-select-sm" style="width: auto;" aria-label="Filter bills by status">
                  <option value="">All Status</option>
                  @foreach($recentBills->pluck('status')->unique()->sort() as $status)
                     <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                  @endforeach
               </select>
            </div>
         @endif
      </div>

      <div id="cbBillNotice" role="status" class="alert mx-3 mt-3 py-2 small" hidden></div>

      @if($recentBills->isEmpty())
         <p class="text-center text-muted small p-4 mb-0">No bills yet. Your recent bills will appear here.</p>
      @else
         <div class="table-responsive">
            <table class="table table-hover cb-recent align-middle mb-0 small">
               <thead>
                  <tr>
                     <th>Bill No.</th>
                     <th>Project</th>
                     <th>Last Updated</th>
                     <th>Status</th>
                     <th class="text-end">Amount</th>
                     <th class="text-end">Action</th>
                  </tr>
               </thead>
               <tbody>
                  @foreach($recentBills as $bill)
                     <tr data-status="{{ $bill->status }}">
                        <td class="fw-semibold text-nowrap">
                           @php($billUrl = route('cb.bills.edit', $bill->id))
                           <a class="cb-bill" href="{{ $billUrl }}">{{ $bill->bill_no ?? '#'.$bill->id }}</a>
                        </td>
                        <td>{{ $bill->project->project_name }}</td>
                        <td class="text-nowrap text-muted">{{ $bill->updated_at?->format('d M Y') ?? '-' }}</td>
                        <td><span class="cb-status {{ $bill->status === 'draft' ? 'cb-draft' : '' }}">{{ ucfirst($bill->status) }}</span></td>
                        <td class="text-end text-nowrap fw-semibold">{{ $bill->total_amount === null ? '-' : '₹'.number_format($bill->total_amount, 2) }}</td>
                        <td class="text-end text-nowrap">
                           <div class="d-inline-flex gap-2 align-middle">
                              <a class="btn btn-sm cb-view" href="{{ $billUrl }}" title="View / Edit Bill" aria-label="View Bill">
                                 <i class="bi bi-eye"></i>
                              </a>
                              <button type="button" class="btn btn-sm btn-outline-danger cb-delete"
                                 data-url="{{ route('cb.bills.destroy', $bill->id) }}" title="Delete Bill" aria-label="Delete Bill">
                                 <i class="bi bi-trash"></i>
                              </button>
                           </div>
                        </td>
                     </tr>
                  @endforeach
                  <tr id="cbNoMatches" hidden>
                     <td colspan="6" class="text-center text-muted py-4">No matching bills found</td>
                  </tr>
               </tbody>
            </table>
         </div>
      @endif
   </div>
</section>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
   const root = document.getElementById('cb-dashboard');
   const activeLetterpads = Number(root.dataset.activeLetterpads || 0);
   const inactiveLetterpads = Number(root.dataset.inactiveLetterpads || 0);
   const totalLetterpads = Number(root.dataset.totalLetterpads || 0);
   const totalBills = Number(root.dataset.totalBills || 0);

   const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
   const textColor = isDark ? '#cbd5e1' : '#475569';
   const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)';
   const borderColor = isDark ? '#1e293b' : '#ffffff';

   // 1. Letterpads Breakdown Donut Chart
   new Chart(document.getElementById('cbLetterpadsChart').getContext('2d'), {
      type: 'doughnut',
      data: {
         labels: ['Active Letterpads', 'Inactive Letterpads'],
         datasets: [{
            data: [activeLetterpads, inactiveLetterpads],
            backgroundColor: ['#16a34a', '#dc2626'],
            hoverOffset: 6,
            borderWidth: 3,
            borderColor: borderColor
         }]
      },
      options: {
         responsive: true,
         maintainAspectRatio: false,
         cutout: '66%',
         plugins: {
            legend: {
               position: 'bottom',
               labels: {
                  color: textColor,
                  padding: 16,
                  usePointStyle: true,
                  pointStyle: 'circle',
                  font: { size: 12, weight: '600', family: 'inherit' }
               }
            }
         }
      }
   });

   // 2. Billing Overview Bar Chart
   new Chart(document.getElementById('cbOverviewChart').getContext('2d'), {
      type: 'bar',
      data: {
         labels: ['Total Letterpads', 'Total Bills'],
         datasets: [{
            label: 'Count',
            data: [totalLetterpads, totalBills],
            backgroundColor: ['#1d3557', '#0284c7'],
            borderRadius: 8,
            maxBarThickness: 56
         }]
      },
      options: {
         responsive: true,
         maintainAspectRatio: false,
         plugins: { legend: { display: false } },
         scales: {
            y: {
               beginAtZero: true,
               grid: { color: gridColor },
               ticks: { color: textColor, precision: 0, font: { size: 11 } }
            },
            x: {
               grid: { display: false },
               ticks: { color: textColor, font: { size: 12, weight: '600' } }
            }
         }
      }
   });

   // 3. Recent Bills Search, Filter & Delete
   const table = document.querySelector('#cb-dashboard .cb-recent');
   if (!table) return;
   const search = document.getElementById('cbSearch');
   const status = document.getElementById('cbStatus');
   const empty = document.getElementById('cbNoMatches');
   const notice = document.getElementById('cbBillNotice');

   function filterBills() {
      const term = search.value.trim().toLowerCase();
      let count = 0;
      for (const row of table.querySelectorAll('tr[data-status]')) {
         const matches = [row.cells[0], row.cells[1]].some(cell => cell.textContent.toLowerCase().includes(term));
         row.hidden = !matches || (status.value !== '' && status.value !== row.dataset.status);
         if (!row.hidden) count++;
      }
      empty.hidden = count > 0;
   }

   search.addEventListener('input', filterBills);
   status.addEventListener('change', filterBills);
   filterBills();

   table.addEventListener('click', async event => {
      const button = event.target.closest('.cb-delete');
      if (!button || button.disabled) return;
      const row = button.closest('tr');
      const number = row.querySelector('.cb-bill').textContent.trim().replace(/^#/, '');
      if (!confirm('Delete bill #' + number + '? This cannot be undone.')) return;

      button.disabled = true;
      notice.hidden = true;
      try {
         const response = await fetch(button.dataset.url, {
            method: 'DELETE',
            headers: {
               Accept: 'application/json',
               'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
         });
         const result = await response.json();
         if (!response.ok) throw new Error(result.message || 'Could not delete the bill.');
         row.remove();
         filterBills();
         notice.classList.remove('alert-danger');
         notice.classList.add('alert-success');
         notice.textContent = 'Bill #' + number + ' deleted.';
      } catch (error) {
         button.disabled = false;
         notice.classList.remove('alert-success');
         notice.classList.add('alert-danger');
         notice.textContent = error instanceof SyntaxError ? 'Refresh the page and try again.' : error.message;
      }
      notice.hidden = false;
   });
});
</script>
@endsection