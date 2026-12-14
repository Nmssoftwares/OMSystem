<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterBank extends Model
{
    use HasFactory;

    public const GLOBAL_COMPANY_ID = 0;

    protected $table = 'master_banks';

    protected $fillable = [
        'company_id',
        'name',
        'short_code',
        'ifsc_prefix',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'is_active'  => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailableForCompany(Builder $query, int $companyId): Builder
    {
        return $query->whereIn('company_id', [self::GLOBAL_COMPANY_ID, $companyId]);
    }

    public function scopeOwnedByCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function isGlobal(): bool
    {
        return (int) $this->company_id === self::GLOBAL_COMPANY_ID;
    }

    public function canManageByCompany(int $companyId): bool
    {
        return !$this->isGlobal() && (int) $this->company_id === $companyId;
    }
}
