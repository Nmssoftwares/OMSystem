<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PettyCashTransaction extends Model
{
    use HasFactory;

    protected $table = 'petty_cash_transactions';

    protected $fillable = [
        'company_id',
        'user_id',
        'amount',
        'transaction_type',
        'payment_mode',
        'bank_account_id',
        'notes',
        'given_by',
        'transaction_date',
    ];

    // Relationship with Worker / User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'given_by');
    }

    // Relationship with Company
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    // Relationship with Transaction Type
    public function transactionType()
    {
        return $this->belongsTo(PettyCashTransactionType::class, 'transaction_type');
    }

    // Relationship with Bank Account
    public function bankAccount()
    {
        return $this->belongsTo(BaCompanyAccount::class, 'bank_account_id');
    }
}
