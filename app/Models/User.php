<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, \Laravel\Sanctum\HasApiTokens;

    // Role Constants for easy reference across the app
    const ROLE_SUPER_ADMIN   = 1;
    const ROLE_COMPANY_ADMIN = 2;
    const ROLE_USER          = 3;

    protected $fillable = [
        'company_id',
        'first_name',
        'last_name',
        'employee_code',
        'designation',
        'department',
        'current_wage',
        'dob',
        'joining_date',
        'gender',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'allow_remote_punch',
        'profile_image',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'last_login_at'     => 'datetime',
            'current_wage'      => 'float',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function assignedModules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'user_modules', 'user_id', 'module_id')
            ->withPivot('company_id')
            ->withTimestamps();
    }

    public function userModules()
    {
        return $this->hasMany(UserModule::class, 'user_id');
    }

    public function bankDetail()
    {
        return $this->hasOne(UserBankDetail::class, 'user_id');
    }

    public function wageLogs()
    {
        return $this->hasMany(UserWageLog::class, 'user_id');
    }
}
