<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $company = Company::findOrFail($user->company_id);

        // Company-assigned active modules via assign_modules table
        $companyModules = Module::query()
            ->join('assign_modules as am', 'am.module_id', '=', 'modules.id')
            ->where('am.company_id', $company->id)
            ->where('modules.status', 1)
            ->orderBy('modules.group_order', 'asc')
            ->orderBy('modules.id', 'asc')
            ->select('modules.*')
            ->distinct()
            ->get();

        // If user has explicit module assignments within the company, intersect; otherwise show company-assigned modules
        $userAssignedIds = method_exists($user, 'assignedModules')
            ? $user->assignedModules()
            ->where('modules.status', 1)
            ->pluck('modules.id')
            : collect();

        $modules = $userAssignedIds->isNotEmpty()
            ? $companyModules->whereIn('id', $userAssignedIds)->values()
            : $companyModules;

        $groupedModules = $modules->groupBy(fn($module) => $module->group_name ?: 'General Operations');

        $companyUsers = User::where('company_id', $company->id)
            ->whereIn('role', [User::ROLE_COMPANY_ADMIN, User::ROLE_USER]);

        $totalTeamMembers = (clone $companyUsers)->count();
        $activeTeamMembers = (clone $companyUsers)->where('status', 1)->count();
        $companyModuleCount = $companyModules->count();

        $hour = now('Asia/Kolkata')->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $userName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'Admin');

        return view('admin.dashboard', [
            'title' => 'Company Admin - Dashboard',
            'company' => $company,
            'greeting' => $greeting,
            'userName' => $userName,
            'totalTeamMembers' => $totalTeamMembers,
            'activeTeamMembers' => $activeTeamMembers,
            'assignedModuleCount' => $modules->count(),
            'companyModuleCount' => $companyModuleCount,
            'groupedModules' => $groupedModules,
            'sidebarModules' => $companyModules,
        ]);
    }
}
