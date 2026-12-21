<?php

namespace App\Http\Controllers\Cb;

use App\Http\Controllers\Controller;
use App\Models\CbBill;
use App\Models\CbLetterpad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class LetterpadController extends Controller
{
    private function records(): Builder
    {
        return CbLetterpad::where('company_id', auth()->user()->company_id);
    }

    public function index()
    {
        $company = auth()->user()->company_id;
        $drafts = CbBill::where('company_id', $company)->where('status', 'draft')
            ->withWhereHas('project', fn ($query) => $query->where('company_id', $company))
            ->latest('updated_at')->orderByDesc('id')->limit(10)->get();

        return view('cb.view_letterpads', ['title' => 'CB - Billing', 'drafts' => $drafts]);
    }

    public function datatable(): JsonResponse
    {
        return DataTables::eloquent($this->records()->select([
            'id', 'name', 'title', 'mobile_primary', 'pan_no', 'status',
        ]))->toJson();
    }

    public function show(int $id): JsonResponse
    {
        $record = $this->records()->findOrFail($id);
        $record->logo_url = $record->logo_path ? route('cb.letterpads.logo', $id) : null;

        return response()->json($record->makeHidden('logo_path'));
    }

    public function logo(int $id)
    {
        $path = $this->records()->findOrFail($id)->logo_path;
        $disk = Storage::disk('public');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->saveLetterpad($request);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->saveLetterpad($request, $id);
    }

    private function saveLetterpad(Request $request, ?int $id = null): JsonResponse
    {
        if ($id !== null) {
            $this->records()->findOrFail($id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:16000'],
            'mobile_primary' => ['required', 'string', 'max:20', 'regex:/^(?=.*[0-9])[0-9+(). -]+$/'],
            'mobile_secondary' => ['nullable', 'string', 'max:20', 'regex:/^(?=.*[0-9])[0-9+(). -]+$/'],
            'pan_no' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'integer', 'in:0,1'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        unset($data['logo']);
        $company = auth()->user()->company_id;
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store("cb/{$company}/letterpads", 'public');
            abort_unless($data['logo_path'], 500, 'Logo upload failed.');
        }

        try {
            $old = DB::transaction(function () use ($data, $id, $company) {
                if ($id === null) {
                    CbLetterpad::create($data + ['company_id' => $company]);
                    return null;
                }

                $record = $this->records()->lockForUpdate()->findOrFail($id);
                $this->records()->whereKey($id)->update($data);

                return isset($data['logo_path']) ? $record->logo_path : null;
            });
        } catch (\Throwable $error) {
            if (isset($data['logo_path'])) {
                Storage::disk('public')->delete($data['logo_path']);
            }
            throw $error;
        }

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $id === null ? response()->json(['success' => true], 201) : $this->show($id);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        abort_unless($this->records()->whereKey($id)->update(['status' => DB::raw('1 - status')]), 404);

        return response()->json(['success' => true]);
    }

    public function destroy(int $id): JsonResponse
    {
        $path = DB::transaction(function () use ($id) {
            $record = $this->records()->lockForUpdate()->findOrFail($id);
            if (CbBill::where('company_id', auth()->user()->company_id)->where('letterpad_id', $id)->exists()) {
                abort(409, 'This letterpad is linked to a bill. Deactivate it instead of deleting it.');
            }
            $this->records()->whereKey($id)->delete();

            return $record->logo_path;
        });
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return response()->json(['success' => true]);
    }
}
