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
            ['name' => 'State Bank of India', 'short_code' => 'SBI', 'ifsc_prefix' => 'SBIN'],
            ['name' => 'Bank of Baroda', 'short_code' => 'BOB', 'ifsc_prefix' => 'BARB'],
            ['name' => 'Punjab National Bank', 'short_code' => 'PNB', 'ifsc_prefix' => 'PUNB'],
            ['name' => 'Canara Bank', 'short_code' => 'CANARA', 'ifsc_prefix' => 'CNRB'],
            ['name' => 'Union Bank of India', 'short_code' => 'UBI', 'ifsc_prefix' => 'UBIN'],
            ['name' => 'Bank of India', 'short_code' => 'BOI', 'ifsc_prefix' => 'BKID'],
            ['name' => 'Indian Bank', 'short_code' => 'INDIAN', 'ifsc_prefix' => 'IDIB'],
            ['name' => 'Central Bank of India', 'short_code' => 'CBI', 'ifsc_prefix' => 'CBIN'],
            ['name' => 'Indian Overseas Bank', 'short_code' => 'IOB', 'ifsc_prefix' => 'IOBA'],
            ['name' => 'UCO Bank', 'short_code' => 'UCO', 'ifsc_prefix' => 'UCBA'],
            ['name' => 'Bank of Maharashtra', 'short_code' => 'BOM', 'ifsc_prefix' => 'MAHB'],
            ['name' => 'Punjab & Sind Bank', 'short_code' => 'PSB', 'ifsc_prefix' => 'PSIB'],
            ['name' => 'HDFC Bank', 'short_code' => 'HDFC', 'ifsc_prefix' => 'HDFC'],
            ['name' => 'ICICI Bank', 'short_code' => 'ICICI', 'ifsc_prefix' => 'ICIC'],
            ['name' => 'Axis Bank', 'short_code' => 'AXIS', 'ifsc_prefix' => 'UTIB'],
            ['name' => 'Kotak Mahindra Bank', 'short_code' => 'KOTAK', 'ifsc_prefix' => 'KKBK'],
            ['name' => 'IndusInd Bank', 'short_code' => 'INDUS', 'ifsc_prefix' => 'INDB'],
            ['name' => 'Yes Bank', 'short_code' => 'YES', 'ifsc_prefix' => 'YESB'],
            ['name' => 'IDFC FIRST Bank', 'short_code' => 'IDFC', 'ifsc_prefix' => 'IDFB'],
            ['name' => 'Federal Bank', 'short_code' => 'FEDERAL', 'ifsc_prefix' => 'FDRL'],
            ['name' => 'RBL Bank', 'short_code' => 'RBL', 'ifsc_prefix' => 'RATN'],
            ['name' => 'South Indian Bank', 'short_code' => 'SIB', 'ifsc_prefix' => 'SIBL'],
            ['name' => 'Bandhan Bank', 'short_code' => 'BANDHAN', 'ifsc_prefix' => 'BDBL'],
            ['name' => 'Karur Vysya Bank', 'short_code' => 'KVB', 'ifsc_prefix' => 'KVBL'],
            ['name' => 'Karnataka Bank', 'short_code' => 'KBL', 'ifsc_prefix' => 'KARB'],
            ['name' => 'City Union Bank', 'short_code' => 'CUB', 'ifsc_prefix' => 'CIUB'],
            ['name' => 'Jammu & Kashmir Bank', 'short_code' => 'JKB', 'ifsc_prefix' => 'JAKA'],
            ['name' => 'CSB Bank', 'short_code' => 'CSB', 'ifsc_prefix' => 'CSBK'],
            ['name' => 'Tamilnad Mercantile Bank', 'short_code' => 'TMB', 'ifsc_prefix' => 'TMBL'],
            ['name' => 'Dhanlaxmi Bank', 'short_code' => 'DLB', 'ifsc_prefix' => 'DLXB'],
            ['name' => 'Nainital Bank', 'short_code' => 'NAINITAL', 'ifsc_prefix' => 'NTBL'],
            ['name' => 'AU Small Finance Bank', 'short_code' => 'AUBANK', 'ifsc_prefix' => 'AUBL'],
            ['name' => 'Equitas Small Finance Bank', 'short_code' => 'EQUITAS', 'ifsc_prefix' => 'ESFB'],
            ['name' => 'Ujjivan Small Finance Bank', 'short_code' => 'UJJIVAN', 'ifsc_prefix' => 'UJVN'],
            ['name' => 'Jana Small Finance Bank', 'short_code' => 'JANA', 'ifsc_prefix' => 'JSFB'],
            ['name' => 'Suryoday Small Finance Bank', 'short_code' => 'SURYODAY', 'ifsc_prefix' => 'SURY'],
            ['name' => 'Utkarsh Small Finance Bank', 'short_code' => 'UTKARSH', 'ifsc_prefix' => 'UTKS'],
            ['name' => 'ESAF Small Finance Bank', 'short_code' => 'ESAF', 'ifsc_prefix' => 'ESMF'],
            ['name' => 'Capital Small Finance Bank', 'short_code' => 'CAPITAL', 'ifsc_prefix' => 'CLBL'],
            ['name' => 'Shivalik Small Finance Bank', 'short_code' => 'SHIVALIK', 'ifsc_prefix' => 'SMCB'],
            ['name' => 'Unity Small Finance Bank', 'short_code' => 'UNITY', 'ifsc_prefix' => 'UNIY'],
            ['name' => 'India Post Payments Bank', 'short_code' => 'IPPB', 'ifsc_prefix' => 'IPOS'],
            ['name' => 'Airtel Payments Bank', 'short_code' => 'AIRTEL', 'ifsc_prefix' => 'AIRP'],
            ['name' => 'Paytm Payments Bank', 'short_code' => 'PAYTM', 'ifsc_prefix' => 'PYTM'],
            ['name' => 'Fino Payments Bank', 'short_code' => 'FINO', 'ifsc_prefix' => 'FINO'],
            ['name' => 'Jio Payments Bank', 'short_code' => 'JIO', 'ifsc_prefix' => 'JIOP'],
            ['name' => 'NSDL Payments Bank', 'short_code' => 'NSDL', 'ifsc_prefix' => 'NSPB'],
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
