<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobilePortalTest extends TestCase
{
    public function test_mobile_contract(): void
    {
        config(['database.default' => 'mobile_test', 'database.connections.mobile_test' => ['driver' => 'sqlite', 'database' => ':memory:'], 'cache.default' => 'array']);
        Storage::fake('public');
        (require database_path('migrations/2026_12_29_000001_create_personal_access_tokens_table.php'))->up();
        DB::unprepared("create table companies(id integer,company_name text,status integer);
 create table users(id integer,company_id integer,first_name text,last_name text,email text,phone text,password text,role integer,status integer,profile_image text,current_wage numeric,updated_at text);
 create table user_wage_logs(id integer,company_id integer,user_id integer,created_at text,old_wage numeric);
 create table at_attendances(company_id integer,user_id integer,attendance_date text,attendance_code integer,day_units numeric);
 create table petty_cash_transactions(id integer,company_id integer,user_id integer,transaction_date text,amount numeric,notes text,transaction_type integer);
 create table petty_cash_transaction_types(id integer,company_id integer,type_name text,is_deduct_from_salary integer);
 create table user_documents(id integer,company_id integer,user_id integer,document_type integer,is_verified integer,document_front_path text);
 create table ba_user_accounts(id integer,company_id integer,user_id integer,account_number text,bank_proof text,submission_type integer);
 insert into companies values(1,'Test',1);
 insert into petty_cash_transaction_types values(1,1,'Advance',1);
 insert into ba_user_accounts values(1,1,1,'12345678','1/um/bank/proof.png',1),(2,2,1,'99999999',null,1);
 insert into user_documents values(1,1,1,1,1,'1/um/documents/front.pdf'),(2,1,2,1,1,null);");
        Storage::disk('public')->put('1/um/bank/proof.png', 'test');
        Storage::disk('public')->put('1/um/documents/front.pdf', 'test');
        DB::table('users')->insert(['id' => 1, 'company_id' => 1, 'email' => 'test@example.test', 'phone' => '900-000-0000', 'password' => Hash::make('local-test-only'), 'role' => 3, 'status' => 1, 'current_wage' => 500]);
        foreach ([[1, 1], [1, 2], [2, 1]] as [$company,$id]) {
            $row = ['company_id' => $company, 'user_id' => $id];
            DB::table('at_attendances')->insert($row + ['attendance_date' => today()->toDateString(), 'attendance_code' => 3, 'day_units' => 1.5]);
            DB::table('petty_cash_transactions')->insert($row + ['transaction_date' => today()->toDateString(), 'transaction_type' => 1, 'amount' => 300]);
        }
        $this->getJson('/api/user/me')->assertUnauthorized();
        $this->postJson('/api/user/login', ['login' => 'test@example.test', 'password' => 'wrong'])->assertUnauthorized();
        foreach (['test@example.test', '9000000000'] as $login) {
            $token = $this->postJson('/api/user/login', compact('login') + ['password' => 'local-test-only'])->assertOk()->json('token');
        }
        $this->withToken($token);
        $this->getJson('/api/user/me')->assertOk()->assertJsonPath('id', 1);
        $this->getJson('/api/user/dashboard?month='.now()->format('Y-m'))->assertOk()->assertJsonPath('total_sallary', 750)->assertJsonPath('remaining_sallary', 450);
        $this->getJson('/api/user/attendance')->assertOk()->assertJsonCount(1, 'records')->assertJsonPath('summary.ot', 1);
        $this->getJson('/api/user/attendance?month=bad')->assertStatus(422);
        $this->getJson('/api/user/petty-cash')->assertOk()->assertJsonPath('total', 300);
        $this->getJson('/api/user/bank-account')->assertOk()->assertJsonCount(1, 'accounts')->assertJsonPath('accounts.0.masked_account_number', '**** **** 5678')->assertJsonPath('accounts.0.bank_proof_url', asset('storage/1/um/bank/proof.png'));
        $this->getJson('/api/user/profile')->assertOk()->assertJsonCount(1, 'documents')->assertJsonPath('documents.0.front_url', asset('storage/1/um/documents/front.pdf'));
        $this->postJson('/api/user/profile', ['email' => 'changed'])->assertStatus(405);
        $this->postJson('/api/user/profile/image', ['profile_image' => UploadedFile::fake()->create('file.pdf')])->assertStatus(422);
        $this->post('/api/user/profile/image', ['email' => 'other@example.test', 'profile_image' => UploadedFile::fake()->image('photo.png')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/api/user/profile/image', ['profile_image' => UploadedFile::fake()->image('large.png')->size(2049)], ['Accept' => 'application/json'])->assertStatus(422);
        $this->getJson('/api/user/dashboard?month='.today()->startOfMonth()->subMonths(11)->format('Y-m'))->assertOk()->assertJsonPath('has_records', false);
        $this->getJson('/api/user/dashboard?month='.today()->startOfMonth()->subMonths(12)->format('Y-m'))->assertStatus(422);
        foreach ([1, 2] as $i) {
            $url = $this->post('/api/user/profile/image', ['profile_image' => UploadedFile::fake()->image('photo.jpg')], ['Accept' => 'application/json'])->assertOk()->json('profile_image_url');
            $this->assertStringContainsString('/storage/profile_images/', $url);
        }
        $this->assertCount(1, Storage::disk('public')->files('profile_images'));
        $profile = ['name' => 'River Test Smith', 'email' => 'river@example.test', 'phone' => '9111111111'];
        DB::table('users')->insert(['id' => 2, 'company_id' => 2, 'email' => 'other@example.test', 'phone' => '988-888-8888']);
        $this->putJson('/api/user/profile', $profile + ['company_id' => 2, 'role' => 1, 'current_wage' => 999, 'documents' => []])->assertUnprocessable();
        $this->putJson('/api/user/profile', ['email' => 'other@example.test'] + $profile)->assertJsonValidationErrors('email');
        $this->putJson('/api/user/profile', ['phone' => '9888888888'] + $profile)->assertJsonValidationErrors('phone');
        $this->putJson('/api/user/profile', $profile)->assertOk()->assertJsonPath('user.name', $profile['name']);
        $this->assertDatabaseHas('users', ['id' => 1, 'first_name' => 'River', 'last_name' => 'Test Smith', 'email' => $profile['email'], 'phone' => $profile['phone'], 'company_id' => 1, 'role' => 3, 'current_wage' => 500]);
        auth()->forgetGuards();
        $this->getJson('/api/user/profile')->assertOk()->assertJsonPath('email', $profile['email'])->assertJsonCount(1, 'documents');
        $change = ['current_password' => 'local-test-only', 'password' => 'replacement-test', 'password_confirmation' => 'replacement-test'];
        $path = '/api/user/profile/password';
        $this->putJson($path, ['current_password' => 'incorrect'] + $change)->assertStatus(422)->assertJsonPath('message', 'Current password is incorrect.');
        $this->putJson($path, ['password_confirmation' => 'mismatch'] + $change)->assertJsonValidationErrors('password');
        $this->putJson($path, ['password' => 'short', 'password_confirmation' => 'short'] + $change)->assertJsonValidationErrors('password');
        $this->putJson($path, ['password' => 'local-test-only', 'password_confirmation' => 'local-test-only'] + $change)->assertJsonValidationErrors('password');
        $this->putJson($path, $change)->assertOk();
        $hash = DB::table('users')->where('id', 1)->value('password');
        $this->assertTrue(Hash::check($change['password'], $hash));
        $this->assertFalse(Hash::check($change['current_password'], $hash));
        auth()->forgetGuards();
        $this->getJson('/api/user/me')->assertOk()->assertJsonPath('name', $profile['name']);
        $this->postJson('/api/user/logout')->assertNoContent();
        auth()->forgetGuards();
        $this->getJson('/api/user/me')->assertUnauthorized();
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
        $this->putJson('/api/user/profile', $profile)->assertUnauthorized();
        $this->putJson('/api/user/profile/password', $change)->assertUnauthorized();
        $this->postJson('/api/user/login', ['login' => $profile['email'], 'password' => $change['current_password']])->assertUnauthorized();
        $this->postJson('/api/user/login', ['login' => $profile['email'], 'password' => $change['password']])->assertOk()->assertJsonPath('user.name', $profile['name'])->assertJsonPath('user.phone', $profile['phone']);

    }
}
