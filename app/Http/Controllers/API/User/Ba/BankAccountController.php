<?php

namespace App\Http\Controllers\API\User\Ba;

use App\Http\Controllers\API\User\MobileController;
use App\Models\BaUserAccount;

class BankAccountController extends MobileController
{
    public function __invoke()
    {
        return ['accounts' => $this->owned(BaUserAccount::class)->latest('id')->get()->map(fn ($b) => [
            'id' => $b->id,
            'bank_name' => $b->bank_name,
            'masked_account_number' => $b->account_number ? '**** **** '.substr($b->account_number, -4) : null,
            'account_holder' => $b->account_holder_name,
            'ifsc_code' => $b->ifsc_code,
            'branch' => $b->branch_name,
            'bank_proof_url' => $this->fileUrl($b->bank_proof, $b->company_id.'/um/bank'),
            'upi_id' => $b->upi_id,
            'upi_number' => $b->upi_number,
            'verified' => (bool) $b->is_verified,
            'submission_type' => $b->submission_type,
        ])];
    }
}
