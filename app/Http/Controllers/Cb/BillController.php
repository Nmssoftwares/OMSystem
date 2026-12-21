<?php

namespace App\Http\Controllers\Cb;

use App\Http\Controllers\Controller;
use App\Models\CbBill;
use App\Models\CbLetterpad;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillController extends Controller
{
    public function options()
    {
        $company = auth()->user()->company_id;

        return response()->json([
            'projects' => Project::where('company_id', $company)->where('status', 1)
                ->orderBy('project_name')->get(['id', 'project_name']),
            'letterpads' => CbLetterpad::where('company_id', $company)->where('status', 1)
                ->orderBy('name')->get(['id', 'name', 'title']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
            'letterpad_id' => ['required', 'integer', 'min:1'],
        ]);

        $bill = DB::transaction(function () use ($data) {
            $company = auth()->user()->company_id;
            foreach (['project_id' => Project::class, 'letterpad_id' => CbLetterpad::class] as $key => $model) {
                $record = $model::where('company_id', $company)->where('status', 1)
                    ->sharedLock()->find($data[$key]);
                if (!$record) {
                    throw ValidationException::withMessages([
                        $key => $key === 'project_id' ? 'Select an active project.' : 'Select an active letterpad.',
                    ]);
                }
            }

            return CbBill::create($data + ['company_id' => $company]);
        });

        return response()->json(['url' => route('cb.bills.edit', $bill->id)], 201);
    }

    private function draft(int $id): CbBill
    {
        $company = auth()->user()->company_id;
        $owned = fn ($query) => $query->where('company_id', $company);

        return CbBill::where('company_id', $company)->where('status', 'draft')
            ->withWhereHas('project', $owned)->withWhereHas('letterpad', $owned)->findOrFail($id);
    }

    public function edit(int $id, BillSheet $sheet)
    {
        $bill = $this->draft($id);
        $letterpad = $bill->letterpad;
        $letterpad->logo_url = $letterpad->logo_path ? route('cb.letterpads.logo', $letterpad->id) : null;

        return view('cb.bill_workspace', [
            'title' => 'CB - Bill Workspace',
            'bill' => $bill,
            'sheet' => $sheet->load($bill),
            'letterpad' => $letterpad->makeHidden('logo_path'),
        ]);
    }

    public function update(Request $request, int $id, BillSheet $sheet)
    {
        $bill = $this->draft($id);
        $number = ['nullable', 'numeric', 'min:0', 'max:999999999999.999999', 'decimal:0,6'];
        $data = $request->validate([
            'bill_no' => ['nullable', 'string', 'max:50'],
            'bill_date' => ['nullable', 'date_format:Y-m-d'],
            'to_name' => ['nullable', 'string', 'max:255'],
            'to_address' => ['nullable', 'string', 'max:16000'],
            'rows' => ['present', 'array', 'list'],
            'rows.*' => ['array:type,description,length,width,nung,rate'],
            'rows.*.type' => ['required', 'in:category,heading,measurement'],
            'rows.*.description' => ['nullable', 'string', 'max:1000'],
            'rows.*.length' => $number,
            'rows.*.width' => $number,
            'rows.*.nung' => $number,
            'rows.*.rate' => $number,
            'charges' => ['present', 'array', 'list'],
            'charges.*' => ['array:description,qty,amount'],
            'charges.*.description' => ['nullable', 'string', 'max:1000'],
            'charges.*.qty' => $number,
            'charges.*.amount' => $number,
        ]);

        $total = DB::transaction(function () use ($bill, $data, $sheet) {
            $query = CbBill::where('company_id', auth()->user()->company_id)
                ->whereKey($bill->id)->where('status', 'draft');
            (clone $query)->lockForUpdate()->firstOrFail();
            $total = $sheet->replace($bill, $data['rows'], $data['charges']);
            unset($data['rows'], $data['charges']);
            $query->update($data + ['total_amount' => $total]);

            return $total;
        });

        return response()->json(['success' => true, 'total_amount' => $total]);
    }
}
