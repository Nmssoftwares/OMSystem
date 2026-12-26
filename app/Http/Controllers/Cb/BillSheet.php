<?php

namespace App\Http\Controllers\Cb;

use App\Models\CbBill;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillSheet
{
    private function details(CbBill $bill, string $table)
    {
        return DB::table($table)->where('company_id', auth()->user()->company_id)
            ->where('bill_id', $bill->id);
    }

    public function load(CbBill $bill): ?array
    {
        if ($bill->total_amount === null) {
            return null;
        }

        return [
            'rows' => $this->details($bill, 'cb_bill_items')->orderBy('position')
                ->get(['type', 'category_id', 'description', 'length', 'width', 'nung', 'rate']),
            'charges' => $this->details($bill, 'cb_bill_extras')->orderBy('position')
                ->get(['description', 'qty', 'rate as amount']),
        ];
    }

    private function paise(float $value): int
    {
        if ($value > 90071992547409) {
            throw ValidationException::withMessages(['amount' => 'The amount exceeds the supported range.']);
        }

        return (int) floor(($value + $value * PHP_FLOAT_EPSILON) * 100 + 0.5);
    }

    // Called inside the draft update transaction with the parent row locked.
    public function replace(CbBill $bill, array $rows, array $charges): string
    {
        $keys = ['company_id' => auth()->user()->company_id, 'bill_id' => $bill->id];
        $items = $extras = [];
        $category = null;
        $sum = 0;

        foreach ($rows as $i => $row) {
            $items[$i] = $keys + [
                'position' => $i, 'type' => $row['type'], 'description' => $row['description'] ?? null,
                'category_id' => $row['type'] === 'category' ? ($row['category_id'] ?? null) : null,
                'length' => $row['length'] ?? null, 'width' => $row['width'] ?? null,
                'nung' => $row['nung'] ?? null, 'rate' => $row['rate'] ?? null,
                'total' => 0, 'amount' => 0,
            ];
            if ($row['type'] === 'category') {
                $category = $i;
            } elseif ($row['type'] === 'measurement') {
                $area = (float) $items[$i]['length'] * (float) $items[$i]['width'] * (float) $items[$i]['nung'];
                $items[$i]['total'] = $area;
                if ($category !== null) {
                    $items[$category]['total'] += $area;
                }
            }
        }

        foreach ($items as $i => $item) {
            if ($item['total'] >= 1e18) {
                throw ValidationException::withMessages(['rows' => 'Measurement total is too large.']);
            }
            if ($item['type'] === 'category') {
                $paise = $this->paise($item['total'] * (float) $item['rate']);
                $items[$i]['amount'] = $paise / 100;
                $sum += $paise;
            }
        }
        foreach ($charges as $i => $charge) {
            $paise = $this->paise((float) ($charge['qty'] ?? 1) * (float) ($charge['amount'] ?? 0));
            $extras[] = $keys + [
                'position' => $i, 'description' => $charge['description'] ?? null,
                'qty' => $charge['qty'] ?? null, 'rate' => $charge['amount'] ?? null,
                'amount' => $paise / 100,
            ];
            $sum += $paise;
        }
        if ($sum > 9007199254740900) {
            throw ValidationException::withMessages(['amount' => 'The bill total is too large.']);
        }

        foreach (['cb_bill_items' => $items, 'cb_bill_extras' => $extras] as $table => $records) {
            $this->details($bill, $table)->delete();
            foreach (array_chunk($records, 75) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }

        return number_format($sum / 100, 2, '.', '');
    }
}
