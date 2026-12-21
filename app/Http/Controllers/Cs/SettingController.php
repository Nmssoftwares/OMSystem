<?php

namespace App\Http\Controllers\Cs;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

abstract class SettingController extends Controller
{
    protected string $model;
    protected string $resource;
    protected int $nameLimit;
    protected array $extraRules = [];

    private function records(): Builder
    {
        return $this->model::where('company_id', auth()->user()->company_id);
    }

    public function index()
    {
        return view('cs.view_'.$this->modelName(), [
            'resource' => $this->resource,
            'title' => 'CS - '.ucfirst($this->resource),
        ]);
    }

    private function modelName(): string
    {
        return str($this->resource)->singular()->toString();
    }

    public function datatable(): JsonResponse
    {
        return DataTables::eloquent($this->records())->toJson();
    }

    private function validated(Request $request, ?Model $record = null): array
    {
        $unique = Rule::unique((new $this->model)->getTable(), 'name')
            ->where('company_id', auth()->user()->company_id);

        if ($record) {
            $unique->ignore($record);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:'.$this->nameLimit, $unique],
            'status' => ['required', 'integer', 'in:0,1'],
            'sorting' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ] + $this->extraRules);

        $data['sorting'] ??= 0;

        return $data;
    }

    public function store(Request $request): JsonResponse
    {
        $record = $this->model::create($this->validated($request) + [
            'company_id' => auth()->user()->company_id,
        ]);

        return response()->json($record, 201);
    }

    public function edit(int $id): JsonResponse
    {
        return response()->json($this->records()->findOrFail($id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $record = $this->records()->findOrFail($id);
        $this->records()->whereKey($id)->update($this->validated($request, $record));

        return response()->json(['success' => true]);
    }

    public function toggleStatus(int $id): JsonResponse
    {
        $record = $this->records()->findOrFail($id);
        $status = 1 - (int) $record->status;
        $this->records()->whereKey($id)->update(['status' => $status]);

        return response()->json(['status' => $status]);
    }

    public function destroy(int $id): JsonResponse
    {
        abort_unless($this->records()->whereKey($id)->delete(), 404);

        return response()->json(['success' => true]);
    }
}
