<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Company;
use App\Models\ProjectType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ProjectController extends Controller
{
    /**
     * Show Projects Listing View
     */
    public function index(Request $request)
    {
        $data['title'] = 'Project Setup - View Projects';
        return view('ps.view_project', $data);
    }

    /**
     * Format a UM user's display name safely across schemas.
     */
    private function formatUserDisplayName(?User $user): string
    {
        if (!$user) {
            return 'NA';
        }

        $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if ($fullName !== '') {
            return $fullName;
        }

        return !empty($user->name) ? (string) $user->name : ('User #' . $user->id);
    }

    /**
     * Datatable AJAX Endpoint for Projects
     */
    public function datatable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        // Eager load projectType and siteIncharge relations
        $projects = Project::with(['projectType', 'siteIncharge'])
            ->where('company_id', $companyId)
            ->withCount(['clientBills' => fn ($bills) => $bills->whereHas('letterpad',
                fn ($pad) => $pad->where('company_id', $companyId)
            )]);

        return DataTables::of($projects)
            ->addColumn('project_info', function ($row) {
                $labelBadge = $row->project_label ? '<span class="badge bg-light text-primary border ms-1">' . e($row->project_label) . '</span>' : '';
                return '<div class="fw-bold text-dark">' . e($row->project_name) . $labelBadge . '</div>';
            })
            ->addColumn('owner_info', function ($row) {
                $ownerLabel = $row->owner_label ? '<br><small class="text-muted">Label: ' . e($row->owner_label) . '</small>' : '';
                return '<div>' . e($row->owner_name ?? 'NA') . $ownerLabel . '</div>';
            })
            ->addColumn('project_type_col', function ($row) {
                return '<div class="fw-semibold text-secondary">' . e($row->projectType->type_name ?? 'NA') . '</div>';
            })
            ->addColumn('site_incharge_col', function ($row) {
                if (!$row->siteIncharge) {
                    return '<span class="text-muted">NA</span>';
                }
                $name = e($this->formatUserDisplayName($row->siteIncharge));
                $phone = !empty($row->siteIncharge->phone) ? '<br><small class="text-muted"><i class="bi bi-telephone me-1" aria-hidden="true"></i>' . e($row->siteIncharge->phone) . '</small>' : '';
                return '<div><span class="fw-semibold text-dark">' . $name . '</span>' . $phone . '</div>';
            })
            ->addColumn('contract_value_col', function ($row) {
                if ($row->contract_value === null || $row->contract_value === '') {
                    return '<span class="text-muted">-</span>';
                }
                return '<span class="fw-semibold text-dark">₹' . number_format((float) $row->contract_value, 2) . '</span>';
            })
            ->addColumn('address_col', fn($row) => e($row->project_address ?? 'NA'))
            ->addColumn('timeline', function ($row) {
                $start = $row->start_date ? Carbon::parse($row->start_date)->format('d-m-Y') : '-';
                $end = $row->end_date ? Carbon::parse($row->end_date)->format('d-m-Y') : '-';
                return '<small class="text-muted">' . $start . ' <br>to ' . $end . '</small>';
            })
            ->addColumn('status_badge', function ($row) {
                $checked = (int) $row->status === 1 ? 'checked' : '';
                return '<div class="form-check form-switch d-flex justify-content-center align-items-center mb-0">
                    <input class="form-check-input status-toggle" type="checkbox" data-id="' . $row->id . '" ' . $checked . ' aria-label="Toggle project status" style="cursor:pointer; width:38px; height:20px;">
                </div>';
            })
            ->addColumn('action', function ($row) {
                $count = (int) $row->client_bills_count;
                $html = '<div class="d-flex align-items-center justify-content-center gap-1">';
                $html .= '<a href="' . route('ps.client-bills.project', $row->id) . '" class="btn btn-sm btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1" title="Bills" aria-label="Bills (' . $count . ')">'
                    . '<i class="bi bi-receipt fs-6" aria-hidden="true"></i>'
                    . ($count > 0 ? '<span class="badge rounded-pill bg-primary">' . $count . '</span>' : '')
                    . '</a>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-primary rounded-pill d-inline-flex align-items-center gap-1"'
                    . ' title="Quotation" data-bs-toggle="modal" data-bs-target="#quotationManager"'
                    . ' data-url="' . e(route('ps.projects.quotation-modal', $row->id)) . '">'
                    . '<i class="bi bi-file-earmark-text fs-6" aria-hidden="true"></i>Quotation</button>';
                $html .= '<a href="' . route('ps.projects.edit', $row->id) . '" class="btn btn-sm btn-outline-primary rounded-circle" title="Edit" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-pencil fs-6" aria-hidden="true"></i></a>';
                $html .= '<button type="button" class="btn btn-sm btn-outline-danger rounded-circle deleteProjectBtn" data-id="' . $row->id . '" title="Delete" style="width:30px; height:30px; display:flex; align-items:center; justify-content:center;"><i class="bi bi-trash fs-6" aria-hidden="true"></i></button>';
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['project_info', 'owner_info', 'project_type_col', 'site_incharge_col', 'contract_value_col', 'timeline', 'status_badge', 'action'])
            ->make(true);
    }

    /**
     * Show Add Project Form
     */
    public function create()
    {
        $companyId = auth()->user()->company_id;

        $data['title']        = 'PS - Add New Project';
        $data['projectTypes'] = ProjectType::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('type_name', 'asc')
            ->get();

        $data['siteIncharges'] = User::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('id', 'asc')
            ->get();

        return view('ps.add_project', $data);
    }

    /**
     * Store New Project via AJAX
     */
    public function store(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;

        $normalizedLabel = $request->filled('project_label')
            ? strtoupper(trim($request->project_label))
            : null;

        $request->merge([
            'project_name'     => is_string($request->project_name) ? trim($request->project_name) : $request->project_name,
            'project_label'    => $normalizedLabel,
            'site_incharge_id' => $request->filled('site_incharge_id') ? $request->site_incharge_id : null,
            'contract_value'   => $request->filled('contract_value') ? $request->contract_value : null,
        ]);

        $request->validate([
            'project_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('projects', 'project_name')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'project_label' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('projects', 'project_label')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'owner_name'      => 'nullable|string|max:255',
            'owner_label'     => 'nullable|string|max:50',
            'project_type_id' => [
                'nullable',
                'integer',
                Rule::exists('project_types', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'site_incharge_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'contract_value'  => 'nullable|numeric|min:0|max:9999999999999.99',
            'project_address' => 'nullable|string|max:500',
            'start_date'      => 'nullable|date|required_with:end_date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
            'status'          => 'required|in:0,1',
        ], [
            'project_name.required'    => 'Project name is required.',
            'project_name.unique'      => 'A project with this name already exists in your company.',
            'project_label.unique'     => 'This project code / label is already in use.',
            'project_type_id.exists'   => 'Selected project type does not belong to your company.',
            'site_incharge_id.exists'  => 'Selected site incharge does not belong to your company.',
            'contract_value.numeric'   => 'Contract value must be a valid number.',
            'contract_value.min'       => 'Contract value cannot be negative.',
            'start_date.required_with' => 'Start date is required when an end date is specified.',
            'end_date.after_or_equal'  => 'End date must be a date after or equal to start date.',
        ]);

        try {
            Project::create([
                'company_id'       => $companyId,
                'project_name'     => $request->project_name,
                'project_label'    => $request->project_label,
                'owner_name'       => $request->owner_name,
                'owner_label'      => $request->owner_label,
                'project_type_id'  => $request->project_type_id,
                'site_incharge_id' => $request->site_incharge_id,
                'contract_value'   => $request->contract_value,
                'project_address'  => $request->project_address,
                'start_date'       => $request->start_date,
                'end_date'         => $request->end_date,
                'status'           => $request->status,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Project created successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to create project: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show Edit Project Form
     */
    public function edit(int $id)
    {
        $companyId = auth()->user()->company_id;

        $data['title']        = 'PS - Edit Project';
        $data['project']      = Project::where('company_id', $companyId)->findOrFail($id);
        $data['projectTypes'] = ProjectType::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('type_name', 'asc')
            ->get();

        $data['siteIncharges'] = User::where('company_id', $companyId)
            ->where('status', 1)
            ->orderBy('id', 'asc')
            ->get();

        return view('ps.edit_project', $data);
    }

    /**
     * Update Project via AJAX
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $project = Project::where('company_id', $companyId)->findOrFail($id);

        $normalizedLabel = $request->filled('project_label')
            ? strtoupper(trim($request->project_label))
            : null;

        $request->merge([
            'project_name'     => is_string($request->project_name) ? trim($request->project_name) : $request->project_name,
            'project_label'    => $normalizedLabel,
            'site_incharge_id' => $request->filled('site_incharge_id') ? $request->site_incharge_id : null,
            'contract_value'   => $request->filled('contract_value') ? $request->contract_value : null,
        ]);

        $request->validate([
            'project_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('projects', 'project_name')
                    ->where(fn($q) => $q->where('company_id', $companyId))
                    ->ignore($project->id),
            ],
            'project_label' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('projects', 'project_label')
                    ->where(fn($q) => $q->where('company_id', $companyId))
                    ->ignore($project->id),
            ],
            'owner_name'      => 'nullable|string|max:255',
            'owner_label'     => 'nullable|string|max:50',
            'project_type_id' => [
                'nullable',
                'integer',
                Rule::exists('project_types', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'site_incharge_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'contract_value'  => 'nullable|numeric|min:0|max:9999999999999.99',
            'project_address' => 'nullable|string|max:500',
            'start_date'      => 'nullable|date|required_with:end_date',
            'end_date'        => 'nullable|date|after_or_equal:start_date',
            'status'          => 'required|in:0,1',
        ], [
            'project_name.required'    => 'Project name is required.',
            'project_name.unique'      => 'A project with this name already exists in your company.',
            'project_label.unique'     => 'This project code / label is already in use.',
            'project_type_id.exists'   => 'Selected project type does not belong to your company.',
            'site_incharge_id.exists'  => 'Selected site incharge does not belong to your company.',
            'contract_value.numeric'   => 'Contract value must be a valid number.',
            'contract_value.min'       => 'Contract value cannot be negative.',
            'start_date.required_with' => 'Start date is required when an end date is specified.',
            'end_date.after_or_equal'  => 'End date must be a date after or equal to start date.',
        ]);

        try {
            $project->update([
                'project_name'     => $request->project_name,
                'project_label'    => $request->project_label,
                'owner_name'       => $request->owner_name,
                'owner_label'      => $request->owner_label,
                'project_type_id'  => $request->project_type_id,
                'site_incharge_id' => $request->site_incharge_id,
                'contract_value'   => $request->contract_value,
                'project_address'  => $request->project_address,
                'start_date'       => $request->start_date,
                'end_date'         => $request->end_date,
                'status'           => $request->status,
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Project updated successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update project: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete Project via AJAX (block if linked operational records exist)
     */
    public function destroy(int $id): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $project = Project::where('company_id', $companyId)->findOrFail($id);

        $linkedTables = [
            'bills',
            'vendor_bills',
            'invoices',
            'expenses',
            'transactions',
            'attendances',
            'daily_wages',
            'project_assignments',
        ];

        foreach ($linkedTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'project_id')) {
                $exists = DB::table($table)->where('project_id', $project->id)->exists();
                if ($exists) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Cannot delete this project because linked records exist. Mark it Inactive instead.',
                    ], 422);
                }
            }
        }

        try {
            $project->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Project deleted successfully.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete project: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update Project Status via AJAX Toggle
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'id'     => 'required|integer|exists:projects,id',
            'status' => 'required|in:0,1',
        ]);

        $companyId = auth()->user()->company_id;
        $project = Project::where('company_id', $companyId)->findOrFail($request->id);

        $project->status = (int) $request->status;
        $project->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Project status updated successfully.',
        ]);
    }

    /**
     * Export Projects to PDF
     */
    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $projects = Project::with(['projectType', 'siteIncharge'])->where('company_id', $companyId)->get();

        $company = Company::find($companyId);

        $data = [
            'projects'     => $projects,
            'company_name' => $company ? $company->company_name : 'OMSystem Portal',
            'company_logo' => $company ? $company->company_logo : 'assets/img/main-logo.png',
        ];

        $pdf = Pdf::loadView('ps.pdf.projects_list', $data);
        return $pdf->download('Projects_List_' . date('Ymd_His') . '.pdf');
    }
}
