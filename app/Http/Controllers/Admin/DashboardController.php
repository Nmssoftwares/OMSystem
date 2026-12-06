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
        $modules = $user->assignedModules()
            ->where('modules.status', 1)
            ->whereHas('assignModules', fn ($query) => $query->where('company_id', $company->id))
            ->orderBy('modules.group_order')
            ->get();

        $groupedModules = $modules->groupBy(fn ($module) => $module->group_name ?: 'General Operations');
        $companyUsers = User::where('company_id', $company->id)
            ->whereIn('role', [User::ROLE_COMPANY_ADMIN, User::ROLE_USER]);
        $totalTeamMembers = (clone $companyUsers)->count();
        $activeTeamMembers = (clone $companyUsers)->where('status', 1)->count();
        $companyModuleCount = Module::where('status', 1)
            ->whereHas('assignModules', fn ($query) => $query->where('company_id', $company->id))
            ->count();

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
            'sidebarModules' => $modules,
        ]);
    }
}
