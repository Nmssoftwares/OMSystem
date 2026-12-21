<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Controller;
use App\Models\CbBill;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class ClientBillController extends Controller
{
    private function bills()
    {
        $company = auth()->user()->company_id;

        return CbBill::query()
            ->join('projects', 'projects.id', '=', 'cb_bills.project_id')
            ->join('cb_letterpads', 'cb_letterpads.id', '=', 'cb_bills.letterpad_id')
            ->where('cb_bills.company_id', $company)
            ->where('projects.company_id', $company)
            ->where('cb_letterpads.company_id', $company);
    }

    public function index(Request $request, ?int $project = null)
    {
        $company = auth()->user()->company_id;
        if ($project === null) {
            $ownedPad = fn ($query) => $query->where('company_id', $company);
            $projects = Project::where('company_id', $company)
                ->whereHas('clientBills.letterpad', $ownedPad)
                ->with(['clientBills' => function ($query) use ($company, $ownedPad) {
                    $query->where('cb_bills.company_id', $company)
                        ->whereHas('letterpad', $ownedPad)
                        ->with(['letterpad' => fn ($pad) => $pad->where('company_id', $company)->select('id', 'name')])
                        ->latest('created_at')->orderByDesc('id');
                }])
                ->orderBy('project_name')->get(['id', 'project_name']);

            return view('ps.client_bills', [
                'title' => 'PS - Client Bills', 'project' => null, 'projects' => $projects,
            ]);
        }

        $selected = Project::where('company_id', $company)->findOrFail($project, ['id', 'project_name']);


        if (!$request->ajax()) {
            return view('ps.client_bills', ['title' => 'PS - Client Bills', 'project' => $selected]);
        }

        $bills = $this->bills()->select([
            'cb_bills.id', 'cb_bills.bill_no', 'cb_bills.bill_date', 'cb_bills.to_name',
            'cb_bills.status', 'cb_bills.total_amount', 'projects.project_name',
            'cb_letterpads.name as letterpad_name',
        ]);
        $bills->where('cb_bills.project_id', $selected->id);

        return DataTables::eloquent($bills)
            ->editColumn('bill_no', fn ($row) => $row->bill_no ?? '#'.$row->id)
            ->editColumn('bill_date', fn ($row) => $row->bill_date ? date('d-m-Y', strtotime($row->bill_date)) : '-')
            ->editColumn('total_amount', fn ($row) => $row->total_amount === null ? '-' : '₹'.number_format($row->total_amount, 2))
            ->editColumn('status', fn ($row) => ucfirst($row->status))
            ->addColumn('action', function ($row) {
                $view = route('ps.client-bills.view', $row->id);
                $pdf = route('ps.client-bills.pdf', $row->id);

                return '<a class="btn btn-sm btn-outline-primary rounded-circle" href="'.e($view).'" title="View bill" aria-label="View bill"><i class="bi bi-eye"></i></a> '
                    .'<a class="btn btn-sm btn-outline-danger rounded-circle" href="'.e($pdf).'" title="Download PDF" aria-label="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>';
            })
            ->rawColumns(['action'])->toJson();
    }

    public function destroy(int $bill)
    {
        $company = auth()->user()->company_id;

        DB::transaction(function () use ($company, $bill) {
            $this->bills()->select('cb_bills.id')->lockForUpdate()->findOrFail($bill);

            foreach (['cb_bill_items', 'cb_bill_extras'] as $table) {
                DB::table($table)->where('company_id', $company)->where('bill_id', $bill)->delete();
            }

            // Prevent a cascading delete if inconsistent child rows remain after scoped deletion.
            $deleted = CbBill::where('company_id', $company)->whereKey($bill)
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('cb_bill_items')
                    ->whereColumn('cb_bill_items.bill_id', 'cb_bills.id'))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('cb_bill_extras')
                    ->whereColumn('cb_bill_extras.bill_id', 'cb_bills.id'))
                ->delete();
            abort_unless($deleted === 1, 409, 'The bill could not be safely deleted.');
        });

        return response()->json(['message' => 'Bill deleted.']);
    }


    private function details(int $id): array
    {
        $bill = $this->bills()->select('cb_bills.*', 'projects.project_name',
            'cb_letterpads.name', 'cb_letterpads.title', 'cb_letterpads.address',
            'cb_letterpads.mobile_primary', 'cb_letterpads.mobile_secondary',
            'cb_letterpads.pan_no', 'cb_letterpads.logo_path')->findOrFail($id);

        $lines = fn ($table) => DB::table($table)->where('company_id', auth()->user()->company_id)
            ->where('bill_id', $bill->id)->orderBy('position')->get();
        $items = $lines('cb_bill_items');
        $extras = $lines('cb_bill_extras');
        $summary = $items->where('type', 'category')->values();
        $ungrouped = $items->takeUntil(fn ($row) => $row->type === 'category')->where('type', 'measurement');
        if ($ungrouped->isNotEmpty()) {
            $summary->prepend((object) [
                'description' => 'Uncategorized', 'total' => $ungrouped->sum('total'), 'rate' => 0, 'amount' => 0,
            ]);
        }

        // Embed only the current company's stored image. PDF generation needs no external requests.
        $logo = null;
        $path = $bill->logo_path;
        $disk = Storage::disk('public');
        if ($path && str_starts_with($path, "cb/{$bill->company_id}/letterpads/") && $disk->exists($path)) {
            $mime = $disk->mimeType($path);
            if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                $logo = 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
            }
        }

        return compact('bill', 'items', 'extras', 'summary', 'logo');
    }

    public function show(int $bill)
    {
        return view('ps.client_bill_view', $this->details($bill) + ['title' => 'PS - Client Bill']);
    }

    public function pdf(int $bill)
    {
        return Pdf::loadView('ps.pdf.client_bill', $this->details($bill) + ['asPdf' => true])
            ->setPaper('a4')->download("client-bill-{$bill}.pdf");
    }
}
