<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BaUserAccount extends Model
{
    use HasFactory;

    public const SUBMISSION_BANK = 1;
    public const SUBMISSION_UPI  = 2;
    public const SUBMISSION_BOTH = 3;

    public const SUBMISSION_TYPES = [
        self::SUBMISSION_BANK => 'Bank Details Only',
        self::SUBMISSION_UPI  => 'UPI Details Only',
        self::SUBMISSION_BOTH => 'Both (Bank & UPI)',
    ];

    protected $table = 'ba_user_accounts';

    protected $fillable = [
        'company_id',
        'user_id',
        'submission_type',
        'account_holder_name',
        'bank_name',
        'account_number',
        'ifsc_code',
        'branch_name',
        'upi_number',
        'upi_id',
        'bank_proof',
        'is_verified',
    ];

    protected $casts = [
        'submission_type' => 'integer',
        'is_verified'     => 'integer',
    ];

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
