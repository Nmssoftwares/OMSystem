<?php

namespace App\Http\Controllers\Cs;

use App\Models\CsUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UnitController extends SettingController
{
    protected string $model = CsUnit::class;
    protected string $resource = 'units';
    protected int $nameLimit = 100;
    protected array $extraRules = ['short_name' => ['required', 'string', 'max:20']];

    private function normalizeUnitValue(string $value): string
    {
        $value = str_replace('&', ' and ', Str::lower($value));
        $value = preg_replace('/[.\x{2024}]+/u', '', $value);
        $value = preg_replace('/[\p{Pd}_]+/u', ' ', $value);
        $value = preg_replace('/\s*(\p{P})\s*/u', '$1', $value);

        return Str::squish($value);
    }

    private function existingValues(?int $except = null): array
    {
        $company = auth()->user()->company_id;
        // Serialize manual and bulk writes, including the first unit in a company.
        DB::table('companies')->where('id', $company)->lockForUpdate()->firstOrFail(['id']);
        $units = CsUnit::where('company_id', $company);
        if ($except !== null) {
            (clone $units)->findOrFail($except, ['id']);
            $units->whereKeyNot($except);
        }

        $values = [];
        foreach ($units->get(['name', 'short_name']) as $unit) {
            $values[$this->normalizeUnitValue($unit->name)] = true;
            if ($unit->short_name !== null) {
                $values[$this->normalizeUnitValue($unit->short_name)] = true;
            }
        }

        return $values;
    }

    private function checkUnit(Request $request, ?int $except = null): void
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:'.$this->nameLimit]] + $this->extraRules);
        $existing = $this->existingValues($except);
        $errors = [];
        foreach (['name' => 'Unit name', 'short_name' => 'Short name'] as $field => $label) {
            $key = $this->normalizeUnitValue($data[$field]);
            if ($key === '') {
                $errors[$field] = "$label is required.";
            } elseif (isset($existing[$key])) {
                $errors[$field] = "$label already exists for this company.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function store(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $this->checkUnit($request);

            return parent::store($request);
        }, 3);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $this->checkUnit($request, $id);

            return parent::update($request, $id);
        }, 3);
    }

    public function downloadTemplate(CategorySpreadsheet $sheet)
    {
        return response($sheet->template(units: true), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="units_import_template.xlsx"',
        ]);
    }

    public function import(Request $request, CategorySpreadsheet $sheet): JsonResponse
    {
        $file = $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt']])['file'];
        $entries = [];
        $header = false;
        $invalid = 0;
        foreach ($sheet->rows($file, units: true) as $row) {
            [$name, $short, $sorting] = array_map(fn ($value) => trim((string) $value), array_slice(array_pad($row, 3, ''), 0, 3));
            if ($name === '' && $short === '' && $sorting === '') {
                continue;
            }
            if (!$header) {
                if (array_map('strtolower', [$name, $short, $sorting]) !== ['unit name', 'short name', 'sorting']) {
                    throw ValidationException::withMessages(['file' => 'Expected Unit Name, Short Name and Sorting in the first row.']);
                }
                $header = true;
                continue;
            }
            if (!mb_check_encoding($name.$short, 'UTF-8') || str_contains($name.$short, "\0")
                || mb_strlen($name) > $this->nameLimit || mb_strlen($short) > 20
                || $this->normalizeUnitValue($name) === '' || $this->normalizeUnitValue($short) === '') {
                $invalid++;
                continue;
            }
            $entries[] = [
                'name' => $name, 'short_name' => $short,
                'sorting' => is_numeric($sorting) && $sorting >= 0 && $sorting <= 2147483647 ? (int) $sorting : 0,
            ];
        }
        if (!$header || (!$entries && !$invalid)) {
            throw ValidationException::withMessages(['file' => 'Enter at least one unit below the column headers.']);
        }

        return DB::transaction(function () use ($entries, $invalid) {
            $company = auth()->user()->company_id;
            $seen = $this->existingValues();
            $added = $duplicates = 0;
            foreach ($entries as $entry) {
                $name = $this->normalizeUnitValue($entry['name']);
                $short = $this->normalizeUnitValue($entry['short_name']);
                $duplicate = isset($seen[$name]) || isset($seen[$short]);
                $seen[$name] = $seen[$short] = true;
                if (!$duplicate) {
                    $unit = CsUnit::where('company_id', $company)->firstOrCreate(
                        ['company_id' => $company, 'name' => $entry['name']],
                        ['short_name' => $entry['short_name'], 'sorting' => $entry['sorting'], 'status' => 1]
                    );
                    if ($unit->wasRecentlyCreated) {
                        $added++;
                        continue;
                    }
                }
                $duplicates++;
            }
            $summary = "$duplicates duplicates skipped";
            if ($invalid) {
                $summary .= ", $invalid invalid";
            }

            return response()->json([
                'message' => "Imported $added units ($summary).",
                'imported' => $added, 'duplicates' => $duplicates, 'skipped' => $duplicates + $invalid,
            ]);
        }, 3);
    }
}
