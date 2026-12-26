<?php

namespace App\Http\Controllers\Cb;

use App\Http\Controllers\Controller;
use App\Models\CbBill;
use App\Models\CbLetterpad;
use App\Models\Project;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

    public function destroy(int $id)
    {
        $company = auth()->user()->company_id;

        DB::transaction(function () use ($company, $id) {
            $bill = CbBill::where('company_id', $company)->whereKey($id);
            (clone $bill)->lockForUpdate()->firstOrFail(['id']);

            foreach (['cb_bill_items', 'cb_bill_extras'] as $table) {
                DB::table($table)->where('company_id', $company)->where('bill_id', $id)->delete();

                // Refuse a cascade if any inconsistent detail still points to this owned bill.
                $bill->whereNotExists(fn ($query) => $query->selectRaw('1')->from($table)
                    ->where('cb_bills.company_id', $company)->whereColumn($table.'.bill_id', 'cb_bills.id'));
            }
            abort_unless($bill->delete() === 1, 409, 'The bill could not be safely deleted.');
        });

        return response()->json(['message' => 'Bill deleted.']);
    }

    private function draft(int $id): CbBill
    {
        $company = auth()->user()->company_id;
        $owned = fn ($query) => $query->where('company_id', $company);

        return CbBill::where('company_id', $company)->where('status', 'draft')
            ->withWhereHas('project', $owned)->withWhereHas('letterpad', $owned)->findOrFail($id);
    }

    public function categoryRates(Request $request, int $project)
    {
        $company = auth()->user()->company_id;
        Project::where('company_id', $company)->findOrFail($project);
        $filter = $request->validate([
            'letterpad_id' => ['sometimes', 'required', 'integer', Rule::exists('cb_letterpads', 'id')->where('company_id', $company)],
        ]);
        $items = DB::table('quotations as q')
            ->when(isset($filter['letterpad_id']), fn ($query) => $query->where('q.letterpad_id', $filter['letterpad_id']))
            ->where('q.company_id', $company)->where('q.project_id', $project)
            ->join('quotation_items as item', 'item.quotation_id', '=', 'q.id')
            ->join('cs_units as unit', 'unit.id', '=', 'item.unit_id')
            ->where('unit.company_id', $company)
            ->leftJoin('cs_categories as category', function ($join) use ($company) {
                $join->on('category.id', '=', 'item.category_id')->where('category.company_id', $company);
            })
            ->where(fn ($query) => $query->whereNull('item.category_id')->orWhereNotNull('category.id'))
            ->orderByDesc('q.sr_no')->orderBy('item.id')
            ->get(['q.id as quotation_id', 'q.sr_no', 'item.category_id', 'item.custom_category_name',
                'category.name', 'unit.name as unit', 'item.price']);

        $groups = [];
        foreach ($items as $item) {
            $custom = $item->category_id === null;
            $name = $custom ? Str::squish((string) $item->custom_category_name) : $item->name;
            if ($name === '') {
                continue;
            }
            $key = $custom ? 'custom:'.Str::lower($name) : 'cat_'.$item->category_id;
            $groups[$key] ??= [
                'key' => $key, 'category_name' => $name, 'category_id' => $item->category_id,
                'unit' => $item->unit, 'rates' => [],
            ];
            $groups[$key]['rates'][] = [
                'quotation_id' => $item->quotation_id, 'sr_no' => (int) $item->sr_no,
                'price' => number_format((float) $item->price, 2, '.', ''),
            ];
        }

        return response()->json(array_values($groups));
    }

    public function rates(int $quotation)
    {
        $company = auth()->user()->company_id;
        $quote = Quotation::where('company_id', $company)->findOrFail($quotation);
        $items = DB::table('quotation_items as item')
            ->join('quotations as q', 'q.id', '=', 'item.quotation_id')
            ->where('q.company_id', $company)->where('q.id', $quote->id)
            ->join('cs_units as unit', 'unit.id', '=', 'item.unit_id')
            ->where('unit.company_id', $company)
            ->leftJoin('cs_categories as category', function ($join) use ($company) {
                $join->on('category.id', '=', 'item.category_id')->where('category.company_id', $company);
            })
            ->where(fn ($query) => $query->whereNull('item.category_id')->orWhereNotNull('category.id'))
            ->orderBy('item.id')
            ->get(['item.category_id', 'category.name as category_name', 'item.custom_category_name',
                'item.price', 'item.unit_id', 'unit.name as unit']);

        $rates = [];
        foreach ($items as $item) {
            $key = $item->category_id ?? 'custom:'.$item->custom_category_name;
            if (isset($rates[$key])) {
                throw ValidationException::withMessages(['quotation_id' => 'Multiple rates for one category. Check the quotation before applying it.']);
            }
            $item->sr_no = (int) $quote->sr_no;
            $item->unit_name = $item->unit;
            $item->price = number_format((float) $item->price, 2, '.', '');
            $rates[$key] = $item;
        }

        return response()->json(['project_id' => $quote->project_id, 'letterpad_id' => $quote->letterpad_id, 'sr_no' => (int) $quote->sr_no, 'rates' => (object) $rates]);
    }

    public function edit(int $id, BillSheet $sheet)
    {
        $bill = $this->draft($id);
        $letterpad = $bill->letterpad;
        $letterpad->logo_url = $letterpad->logo_path ? route('cb.letterpads.logo', $letterpad->id) : null;

        return view('cb.bill_workspace', [
            'title' => 'CB - Bill Workspace',
            'bill' => $bill,
            'quotations' => Quotation::where('company_id', auth()->user()->company_id)
                ->where('project_id', $bill->project_id)
                ->where(function ($query) use ($bill) {
                    $query->where('letterpad_id', $bill->letterpad_id)->whereExists(fn ($items) => $items->selectRaw('1')->from('quotation_items')
                        ->whereColumn('quotation_id', 'quotations.id'));
                    if ($bill->quotation_id) {
                        $query->orWhere('quotations.id', $bill->quotation_id);
                    }
                })->orderByDesc('sr_no')
                ->get(['id', 'sr_no', 'quotation_no', 'quotation_date']),
            'sheet' => $sheet->load($bill),
            'letterpad' => $letterpad->makeHidden('logo_path'),
        ]);
    }

    public function update(Request $request, int $id, BillSheet $sheet)
    {
        $bill = $this->draft($id);
        $number = ['nullable', 'numeric', 'min:0', 'max:999999999999.999999', 'decimal:0,6'];
        $data = $request->validate([
            'quotation_id' => ['nullable', 'integer', 'min:1'],
            'bill_no' => ['nullable', 'string', 'max:50'],
            'bill_date' => ['nullable', 'date_format:Y-m-d'],
            'to_name' => ['nullable', 'string', 'max:255'],
            'to_address' => ['nullable', 'string', 'max:16000'],
            'rows' => ['present', 'array', 'list'],
            'rows.*' => ['array:type,category_id,description,length,width,nung,rate'],
            'rows.*.type' => ['required', 'in:category,heading,measurement'],
            'rows.*.category_id' => ['nullable', 'integer',
                Rule::exists('cs_categories', 'id')->where('company_id', auth()->user()->company_id)],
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
            $locked = (clone $query)->lockForUpdate()->firstOrFail();
            if (array_key_exists('quotation_id', $data)) {
                $data['quotation_sr_no'] = null;
                if ($data['quotation_id'] !== null) {
                    $quote = Quotation::where('company_id', auth()->user()->company_id)
                        ->where('project_id', $locked->project_id)
                        ->when($locked->quotation_id != $data['quotation_id'],
                            fn ($query) => $query->where('letterpad_id', $locked->letterpad_id))
                        ->sharedLock()->find($data['quotation_id']);
                    if (!$quote) {
                        throw ValidationException::withMessages(['quotation_id' => 'Select a quotation for this project.']);
                    }
                    $data['quotation_sr_no'] = $quote->sr_no;
                }
            }
            $total = $sheet->replace($bill, $data['rows'], $data['charges']);
            unset($data['rows'], $data['charges']);
            $query->update($data + ['total_amount' => $total]);

            return $total;
        });

        return response()->json(['success' => true, 'total_amount' => $total]);
    }
}
