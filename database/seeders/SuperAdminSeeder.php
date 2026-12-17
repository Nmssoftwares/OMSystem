<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\BaCompanyAccount;
use App\Models\User;
use App\Models\Company;

class SuperAdminSeeder extends Seeder
{
   /**
    * Run the database seeds.
    */
   public function run(): void
   {
      // Create Company
      $company = Company::create([
         'company_name' => 'OMSystem',
         'company_address' => 'Sama Savli Road, Vadodara, Gujarat, India',
         'status' => 1,
      ]);

      // Create Default Cash Account for Company
      $cashAccount = BaCompanyAccount::firstOrCreate(
         [
            'company_id'     => $company->id,
            'account_number' => 'CASH-' . $company->id,
         ],
         [
            'bank_name'           => 'Cash in Hand',
            'account_holder_name' => $company->company_name,
            'ifsc_code'           => null,
            'branch_name'         => null,
            'account_type'        => BaCompanyAccount::TYPE_CASH,
            'opening_balance'     => 0.00,
            'current_balance'     => 0.00,
            'is_default'          => false,
            'is_system_default'   => true,
            'status'              => 1,
            'notes'               => 'Default system cash account for cash payments and petty cash.',
         ]
      );

      // Attach default Cash payment mode
      $cashAccount->paymentModes()->firstOrCreate([
         'company_id'   => $company->id,
         'payment_mode' => 'cash',
      ]);

      // Create Super Admin
      User::create([
         'first_name' => 'Super',
         'last_name'  => 'Admin',
         'email'      => 'Super@gmail.com',
         'password'   => Hash::make('Super@123'),
         'company_id' => $company->id,
         'role'       => 1,
         'status'     => 1,
         'phone'      => '999-999-9999',
      ]);

      // Create Admin
      User::create([
         'first_name' => 'Admin',
         'last_name'  => 'Admin',
         'email'      => 'admin@gmail.com',
         'password'   => Hash::make('Admin@123'),
         'company_id' => $company->id,
         'role'       => 2,
         'status'     => 1,
         'phone'      => '888-888-8888',
      ]);

      // Create User
      User::create([
         'first_name' => 'User',
         'last_name'  => 'User',
         'email'      => 'user@gmail.com',
         'password'   => Hash::make('User@123'),
         'company_id' => $company->id,
         'role'       => 3,
         'status'     => 1,
         'phone'      => '777-777-7777',
      ]);
   }
}
