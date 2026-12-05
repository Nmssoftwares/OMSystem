<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PettyCashTransactionType extends Model
{
    use HasFactory;

    protected $table = 'petty_cash_transaction_types';

    protected $fillable = [
        'company_id',
        'type_name',
        'is_deduct_from_salary',
        'status',
    ];

    protected $casts = [
        'is_deduct_from_salary' => 'boolean',
        'status'                => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function transactions()
    {
        return $this->hasMany(PettyCashTransaction::class, 'transaction_type');
    }
}
