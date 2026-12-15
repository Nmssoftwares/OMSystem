<?php

namespace Database\Seeders;

use App\Models\MasterBank;
use Illuminate\Database\Seeder;

class MasterBankSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $globalId = MasterBank::GLOBAL_COMPANY_ID;

        $banks = [
            ['name' => 'State Bank of India', 'short_code' => 'SBI', 'ifsc_prefix' => 'SBIN0'],
            ['name' => 'Bank of Baroda', 'short_code' => 'BOB', 'ifsc_prefix' => 'BARB0'],
            ['name' => 'Punjab National Bank', 'short_code' => 'PNB', 'ifsc_prefix' => 'PUNB0'],
            ['name' => 'Canara Bank', 'short_code' => 'CANARA', 'ifsc_prefix' => 'CNRB0'],
            ['name' => 'Union Bank of India', 'short_code' => 'UBI', 'ifsc_prefix' => 'UBIN0'],
            ['name' => 'Bank of India', 'short_code' => 'BOI', 'ifsc_prefix' => 'BKID0'],
            ['name' => 'Indian Bank', 'short_code' => 'INDIAN', 'ifsc_prefix' => 'IDIB0'],
            ['name' => 'Central Bank of India', 'short_code' => 'CBI', 'ifsc_prefix' => 'CBIN0'],
            ['name' => 'Indian Overseas Bank', 'short_code' => 'IOB', 'ifsc_prefix' => 'IOBA0'],
            ['name' => 'UCO Bank', 'short_code' => 'UCO', 'ifsc_prefix' => 'UCBA0'],
            ['name' => 'Bank of Maharashtra', 'short_code' => 'BOM', 'ifsc_prefix' => 'MAHB0'],
            ['name' => 'Punjab & Sind Bank', 'short_code' => 'PSB', 'ifsc_prefix' => 'PSIB0'],
            ['name' => 'HDFC Bank', 'short_code' => 'HDFC', 'ifsc_prefix' => 'HDFC0'],
            ['name' => 'ICICI Bank', 'short_code' => 'ICICI', 'ifsc_prefix' => 'ICIC0'],
            ['name' => 'Axis Bank', 'short_code' => 'AXIS', 'ifsc_prefix' => 'UTIB0'],
            ['name' => 'Kotak Mahindra Bank', 'short_code' => 'KOTAK', 'ifsc_prefix' => 'KKBK0'],
            ['name' => 'IndusInd Bank', 'short_code' => 'INDUS', 'ifsc_prefix' => 'INDB0'],
            ['name' => 'Yes Bank', 'short_code' => 'YES', 'ifsc_prefix' => 'YESB0'],
            ['name' => 'IDFC FIRST Bank', 'short_code' => 'IDFC', 'ifsc_prefix' => 'IDFB0'],
            ['name' => 'Federal Bank', 'short_code' => 'FEDERAL', 'ifsc_prefix' => 'FDRL0'],
            ['name' => 'RBL Bank', 'short_code' => 'RBL', 'ifsc_prefix' => 'RATN0'],
            ['name' => 'South Indian Bank', 'short_code' => 'SIB', 'ifsc_prefix' => 'SIBL0'],
            ['name' => 'Bandhan Bank', 'short_code' => 'BANDHAN', 'ifsc_prefix' => 'BDBL0'],
            ['name' => 'Karur Vysya Bank', 'short_code' => 'KVB', 'ifsc_prefix' => 'KVBL0'],
            ['name' => 'Karnataka Bank', 'short_code' => 'KBL', 'ifsc_prefix' => 'KARB0'],
            ['name' => 'City Union Bank', 'short_code' => 'CUB', 'ifsc_prefix' => 'CIUB0'],
            ['name' => 'Jammu & Kashmir Bank', 'short_code' => 'JKB', 'ifsc_prefix' => 'JAKA0'],
            ['name' => 'CSB Bank', 'short_code' => 'CSB', 'ifsc_prefix' => 'CSBK0'],
            ['name' => 'Tamilnad Mercantile Bank', 'short_code' => 'TMB', 'ifsc_prefix' => 'TMBL0'],
            ['name' => 'Dhanlaxmi Bank', 'short_code' => 'DLB', 'ifsc_prefix' => 'DLXB0'],
            ['name' => 'Nainital Bank', 'short_code' => 'NAINITAL', 'ifsc_prefix' => 'NTBL0'],
            ['name' => 'AU Small Finance Bank', 'short_code' => 'AUBANK', 'ifsc_prefix' => 'AUBL0'],
            ['name' => 'Equitas Small Finance Bank', 'short_code' => 'EQUITAS', 'ifsc_prefix' => 'ESFB0'],
            ['name' => 'Ujjivan Small Finance Bank', 'short_code' => 'UJJIVAN', 'ifsc_prefix' => 'UJVN0'],
            ['name' => 'Jana Small Finance Bank', 'short_code' => 'JANA', 'ifsc_prefix' => 'JSFB0'],
            ['name' => 'Suryoday Small Finance Bank', 'short_code' => 'SURYODAY', 'ifsc_prefix' => 'SURY0'],
            ['name' => 'Utkarsh Small Finance Bank', 'short_code' => 'UTKARSH', 'ifsc_prefix' => 'UTKS0'],
            ['name' => 'ESAF Small Finance Bank', 'short_code' => 'ESAF', 'ifsc_prefix' => 'ESMF0'],
            ['name' => 'Capital Small Finance Bank', 'short_code' => 'CAPITAL', 'ifsc_prefix' => 'CLBL0'],
            ['name' => 'Shivalik Small Finance Bank', 'short_code' => 'SHIVALIK', 'ifsc_prefix' => 'SMCB0'],
            ['name' => 'Unity Small Finance Bank', 'short_code' => 'UNITY', 'ifsc_prefix' => 'UNIY0'],
            ['name' => 'India Post Payments Bank', 'short_code' => 'IPPB', 'ifsc_prefix' => 'IPOS0'],
            ['name' => 'Airtel Payments Bank', 'short_code' => 'AIRTEL', 'ifsc_prefix' => 'AIRP0'],
            ['name' => 'Paytm Payments Bank', 'short_code' => 'PAYTM', 'ifsc_prefix' => 'PYTM0'],
            ['name' => 'Fino Payments Bank', 'short_code' => 'FINO', 'ifsc_prefix' => 'FINO0'],
            ['name' => 'Jio Payments Bank', 'short_code' => 'JIO', 'ifsc_prefix' => 'JIOP0'],
            ['name' => 'NSDL Payments Bank', 'short_code' => 'NSDL', 'ifsc_prefix' => 'NSPB0'],
        ];

        $rows = array_map(fn(array $bank) => [
            'company_id'  => $globalId,
            'name'        => $bank['name'],
            'short_code'  => $bank['short_code'],
            'ifsc_prefix' => $bank['ifsc_prefix'],
            'is_active'   => true,
            'created_at'  => $now,
            'updated_at'  => $now,
        ], $banks);

        MasterBank::upsert(
            $rows,
            ['company_id', 'name'],
            ['short_code', 'ifsc_prefix', 'is_active', 'updated_at']
        );
    }
}
