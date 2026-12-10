<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectPayment;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $data['title'] = 'Project Setup - Dashboard';

        // Core metrics
        $data['totalProjects'] = Project::where('company_id', $companyId)->count();
        $data['activeProjects'] = Project::where('company_id', $companyId)->where('status', 1)->count();
        $data['inactiveProjects'] = Project::where('company_id', $companyId)->where('status', 0)->count();

        // Contract value, client receipts & site incharge coverage
        $totalContractValue = (float) Project::where('company_id', $companyId)->sum('contract_value');
        $totalReceivedPayments = (float) ProjectPayment::where('company_id', $companyId)->sum('amount');

        $data['totalContractValue'] = $totalContractValue;
        $data['activeContractValue'] = (float) Project::where('company_id', $companyId)
            ->where('status', 1)
            ->sum('contract_value');
        $data['totalReceivedPayments'] = $totalReceivedPayments;
        $data['pendingReceivable'] = max(0.0, $totalContractValue - $totalReceivedPayments);

        $data['assignedInchargesCount'] = Project::where('company_id', $companyId)
            ->where('status', 1)
            ->whereNotNull('site_incharge_id')
            ->count();

        // Ongoing vs scheduled end-date breakdown
        $data['ongoingProjects'] = Project::where('company_id', $companyId)
            ->where('status', 1)
            ->whereNull('end_date')
            ->count();

        $data['scheduledProjects'] = Project::where('company_id', $companyId)
            ->where('status', 1)
            ->whereNotNull('end_date')
            ->count();

        // Projects grouped by Project Type for bar chart
        $data['projectsByType'] = Project::where('projects.company_id', $companyId)
            ->leftJoin('project_types', 'projects.project_type_id', '=', 'project_types.id')
            ->select(
                DB::raw("COALESCE(project_types.type_name, 'General') as type_name"),
                DB::raw('COUNT(projects.id) as total')
            )
            ->groupBy('type_name')
            ->orderByDesc('total')
            ->take(6)
            ->get();

        // Recent project receipts
        $data['recentPayments'] = ProjectPayment::with(['project', 'companyAccount'])
            ->where('company_id', $companyId)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        return view('ps.dashboard', $data);
    }
}
