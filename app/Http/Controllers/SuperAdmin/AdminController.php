<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function index()
    {
        return view('superadmin.admins.index', [
            'title' => 'Super Admin - Company Admins',
            'admins' => User::with(['company', 'userModules.module'])
                ->where('role', User::ROLE_COMPANY_ADMIN)
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function create()
    {
        return view('superadmin.admins.form', [
            'title' => 'Super Admin - Create Admin',
            'admin' => new User(['status' => 1]),
            'companies' => $this->companies(),
            'selectedModuleIds' => old('modules', []),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['integer', 'distinct', 'exists:modules,id'],
        ]);
        $company = Company::where('status', 1)->find($validated['company_id']);
        if (!$company) {
            throw ValidationException::withMessages(['company_id' => 'Select an active company.']);
        }
        $moduleIds = $this->validatedModuleIds($request, $company->id);

        DB::transaction(function () use ($validated, $company, $moduleIds): void {
            $admin = User::create([
                'company_id' => $company->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'] ?? null,
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_COMPANY_ADMIN,
                'status' => 1,
            ]);
            $this->syncModules($admin, $company->id, $moduleIds);
        });

        return redirect()->route('superadmin.admins.index')->with('success', 'Company Admin created and module access saved.');
    }

    public function edit(int $admin)
    {
        $admin = User::where('role', User::ROLE_COMPANY_ADMIN)->findOrFail($admin);
        return view('superadmin.admins.form', [
            'title' => 'Super Admin - Edit Admin',
            'admin' => $admin,
            'companies' => $this->companies($admin->company_id),
            'selectedModuleIds' => old('modules', UserModule::where('user_id', $admin->id)->pluck('module_id')->all()),
        ]);
    }

    public function update(Request $request, int $admin)
    {
        $admin = User::where('role', User::ROLE_COMPANY_ADMIN)->findOrFail($admin);
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'status' => ['required', 'in:0,1'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['integer', 'distinct', 'exists:modules,id'],
        ]);
        $company = Company::findOrFail($validated['company_id']);
        $moduleIds = $this->validatedModuleIds($request, $company->id);

        DB::transaction(function () use ($request, $validated, $admin, $company, $moduleIds): void {
            $admin->company_id = $company->id;
            $admin->first_name = $validated['first_name'];
            $admin->last_name = $validated['last_name'] ?? null;
            $admin->email = $validated['email'];
            $admin->phone = $validated['phone'] ?? null;
            $admin->status = (int) $validated['status'];
            if ($request->filled('password')) {
                $admin->password = Hash::make($validated['password']);
            }
            $admin->save();
            $this->syncModules($admin, $company->id, $moduleIds);
        });

        return redirect()->route('superadmin.admins.index')->with('success', 'Company Admin and module access updated.');
    }

    private function companies(?int $currentCompanyId = null)
    {
        return Company::with(['assignModules.module'])
            ->where(function ($query) use ($currentCompanyId): void {
                $query->where('status', 1);
                if ($currentCompanyId) {
                    $query->orWhereKey($currentCompanyId);
                }
            })
            ->orderBy('company_name')
            ->get();
    }

    private function validatedModuleIds(Request $request, int $companyId): array
    {
        $moduleIds = collect($request->input('modules', []))->map(fn ($id) => (int) $id)->unique()->values();
        $validIds = Module::whereIn('id', $moduleIds)
            ->where('status', 1)
            ->whereHas('assignModules', fn ($query) => $query->where('company_id', $companyId))
            ->pluck('id')
            ->map(fn ($id) => (int) $id);
        if ($validIds->count() !== $moduleIds->count()) {
            throw ValidationException::withMessages(['modules' => 'Admins can only be assigned active modules subscribed to their company.']);
        }
        return $validIds->all();
    }

    private function syncModules(User $admin, int $companyId, array $moduleIds): void
    {
        UserModule::where('user_id', $admin->id)->delete();
        $now = now();
        $rows = collect($moduleIds)->map(fn ($moduleId) => [
            'company_id' => $companyId,
            'user_id' => $admin->id,
            'module_id' => $moduleId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();
        if ($rows) {
            UserModule::insert($rows);
        }
    }
}
