<?php

namespace App\Http\Controllers\Cs;

use App\Models\CsCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends SettingController
{
    protected string $model = CsCategory::class;
    protected string $resource = 'categories';
    protected int $nameLimit = 150;

    private function normalizeCategoryName(string $name): string
    {
        $name = str_replace('&', ' and ', Str::lower($name));
        $name = preg_replace('/\s*([\p{P}])\s*/u', '$1', $name);

        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    private function existingNames(?int $except = null): array
    {
        $company = auth()->user()->company_id;
        // Serialize category writes even when this company has no categories yet.
        DB::table('companies')->where('id', $company)->lockForUpdate()->firstOrFail(['id']);
        $categories = CsCategory::where('company_id', $company);
        if ($except !== null) {
            (clone $categories)->findOrFail($except, ['id']);
            $categories->whereKeyNot($except);
        }

        $names = [];
        foreach ($categories->pluck('name') as $name) {
            $names[$this->normalizeCategoryName($name)] = true;
        }

        return $names;
    }

    private function checkName(Request $request, ?int $except = null): void
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:'.$this->nameLimit]]);
        $names = $this->existingNames($except);
        if (isset($names[$this->normalizeCategoryName($data['name'])])) {
            throw ValidationException::withMessages(['name' => 'This category already exists.']);
        }
    }

    public function store(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $this->checkName($request);

            return parent::store($request);
        }, 3);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $this->checkName($request, $id);

            return parent::update($request, $id);
        }, 3);
    }

    public function downloadTemplate(CategorySpreadsheet $sheet)
    {
        return response($sheet->template(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="categories_import_template.xlsx"',
        ]);
    }

    public function import(Request $request, CategorySpreadsheet $sheet)
    {
        $file = $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt']])['file'];
        $company = auth()->user()->company_id;
        $header = false;
        $duplicates = $invalid = 0;
        $entries = [];
        foreach ($sheet->rows($file) as $row) {
            $sorting = trim((string) ($row[0] ?? ''));
            $name = trim((string) ($row[1] ?? ''));
            if ($sorting === '' && $name === '') {
                continue;
            }
            if (!$header) {
                if (Str::lower($sorting) !== 'sorting' || Str::lower($name) !== 'category name') {
                    throw ValidationException::withMessages(['file' => 'Use Sorting and Category Name as the first two column headers.']);
                }
                $header = true;
                continue;
            }
            if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > $this->nameLimit
                || str_contains($name, "\0")) {
                $invalid++;
                continue;
            }
            $key = $this->normalizeCategoryName($name);
            if (isset($entries[$key])) {
                $duplicates++;
                continue;
            }
            $entries[$key] = [
                'name' => $name,
                'sorting' => is_numeric($sorting) && $sorting >= 0 && $sorting <= 2147483647 ? (int) $sorting : 0,
            ];
        }
        if (!$header || (!$entries && !$invalid)) {
            throw ValidationException::withMessages(['file' => 'Add at least one category below the template headers.']);
        }

        return DB::transaction(function () use ($entries, $company, $duplicates, $invalid) {
            $existing = $this->existingNames();
            $added = 0;
            foreach ($entries as $key => $entry) {
                if (isset($existing[$key])) {
                    $duplicates++;
                    continue;
                }
                $record = CsCategory::where('company_id', $company)->firstOrCreate(
                    ['company_id' => $company, 'name' => $entry['name']],
                    ['sorting' => $entry['sorting'], 'status' => 1]
                );
                if ($record->wasRecentlyCreated) {
                    $added++;
                } else {
                    $duplicates++;
                }
            }

            $summary = "$duplicates duplicates skipped";
            if ($invalid) {
                $summary .= ", $invalid invalid rows skipped";
            }

            return response()->json([
                'message' => "Imported $added categories ($summary).",
                'imported' => $added, 'updated' => 0, 'duplicates' => $duplicates,
                'skipped' => $duplicates + $invalid,
            ]);
        }, 3);
    }
}
