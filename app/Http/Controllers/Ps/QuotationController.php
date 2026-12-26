<?php

namespace App\Http\Controllers\Ps;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    private function owned(string $table): Builder
    {
        return DB::table($table)->where('company_id', auth()->user()->company_id);
    }

    private function versions(int $project): Builder
    {
        return $this->owned('quotations')->where('project_id', $project);
    }

    private function items(int $quotation): Builder
    {
        return DB::table('quotation_items')->where('quotation_id', $quotation)
            ->whereIn('quotation_id', $this->owned('quotations')->select('id'));
    }

    public function index(Request $request, int $project)
    {
        $data = $request->validate(['quotation_id' => ['nullable', 'integer', 'min:1']]);

        return view('ps.quotations', $this->quotationData($project, $data['quotation_id'] ?? null)
            + ['title' => 'PS - Project Quotation']);
    }

    private function exportData(int $id): array
    {
        $quote = $this->owned('quotations')->where('id', $id)->firstOrFail();
        $project = $this->owned('projects')->where('id', $quote->project_id)->firstOrFail();
        $letterpad = $this->owned('cb_letterpads')->where('id', $quote->letterpad_id)->firstOrFail();
        $categories = $this->owned('cs_categories')->pluck('name', 'id');
        $units = $this->owned('cs_units')->pluck('name', 'id');
        $items = $this->items($id)->orderBy('id')->get();
        foreach ($items as $item) {
            $item->category = $categories[$item->category_id] ?? '';
            $item->unit = $units[$item->unit_id] ?? '';
            $item->price = number_format((float) $item->price, 2, '.', '');
        }

        return compact('quote', 'project', 'letterpad', 'items');
    }

    public function exportExcel(int $quotation, QuotationWorkbook $workbook)
    {
        $data = $this->exportData($quotation);
        $quote = $data['quote'];

        return response($workbook->render($data['items']), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="quotation-'.$quote->project_id.'-sr-'.$quote->sr_no.'.xlsx"',
        ]);
    }

    public function exportPdf(int $quotation)
    {
        $data = $this->exportData($quotation);
        $quote = $data['quote'];
        $logo = null;
        $path = $data['letterpad']->logo_path;
        $disk = Storage::disk('public');
        if ($path && str_starts_with($path, "cb/{$quote->company_id}/letterpads/")
            && !str_contains($path, '..') && $disk->exists($path)) {
            $mime = $disk->mimeType($path);
            if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                $logo = 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
            }
        }

        return Pdf::loadView('ps.pdf.quotation', $data + ['logo' => $logo])->setPaper('a4')
            ->download("quotation-{$quote->project_id}-sr-{$quote->sr_no}.pdf");
    }

    public function modal(Request $request, int $project)
    {
        $data = $request->validate(['quotation_id' => ['nullable', 'integer', 'min:1']]);

        return response()->json($this->quotationData($project, $data['quotation_id'] ?? null));
    }

    private function quotationData(int $project, ?int $selected): array
    {
        $site = $this->owned('projects')->where('id', $project)->firstOrFail(['id', 'project_name as name']);
        $versions = $this->versions($project)->orderByDesc('sr_no')
            ->get(['id', 'sr_no', 'quotation_no', 'quotation_date', 'status', 'letterpad_id']);
        foreach ($versions as $index => $version) {
            $version->is_latest = $index === 0;
        }

        $current = $selected ? $versions->firstWhere('id', $selected) : $versions->first();
        abort_if($selected && !$current, 404, 'Quotation not found for this project.');
        if ($current) {
            $current = clone $current;
            $current->can_remove = $current->is_latest && (int) $current->sr_no === 1
                && !$this->owned('cb_bills')->where('quotation_id', $current->id)->exists();
            $current->excel_url = route('ps.quotations.export-excel', $current->id);
            $current->pdf_url = route('ps.quotations.export-pdf', $current->id);
            $current->items = $this->items($current->id)->orderBy('id')
                ->get(['id', 'category_id', 'custom_category_name', 'unit_id', 'price']);
            // Preview a previous sheet for legacy empty drafts without writing on GET.
            if ($current->is_latest && $current->sr_no > 1 && $current->items->isEmpty()) {
                $previous = $this->versions($project)->where('sr_no', '<', $current->sr_no)
                    ->whereExists(fn ($query) => $query->selectRaw('1')->from('quotation_items')
                        ->whereColumn('quotation_id', 'quotations.id'))
                    ->orderByDesc('sr_no')->first();
                if ($previous) {
                    $current->preview_sr_no = $previous->sr_no;
                    $current->preview_items = $this->items($previous->id)->orderBy('id')
                        ->get(['category_id', 'custom_category_name', 'unit_id', 'price']);
                }
            }
            $current->letterpad_name = $this->owned('cb_letterpads')->where('id', $current->letterpad_id)->value('name');
            $current->delete_url = route('ps.quotations.destroy', $current->id);
            $current->update_url = route('ps.quotations.update', $current->id);
            $current->revise_url = route('ps.quotations.revise', $current->id);
        }

        return [
            'project' => $site,
            'letterpads' => $this->owned('cb_letterpads')->where('status', 1)->orderBy('name')->get(['id', 'name']),
            'cs_categories' => $this->owned('cs_categories')->orderBy('name')->get(['id', 'name']),
            'cs_units' => $this->owned('cs_units')->orderBy('name')->get(['id', 'name']),
            'revisions' => $versions,
            'current' => $current,
            'store_url' => route('ps.projects.quotations.store', $project),
        ];
    }

    private function saved(int $project, int $id, string $message)
    {
        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message] + $this->quotationData($project, $id));
        }

        return to_route('ps.projects.quotations', ['project' => $project, 'quotation_id' => $id])->with('success', $message);
    }

    public function revisions(int $project)
    {
        $this->owned('projects')->where('id', $project)->firstOrFail();

        return response()->json($this->versions($project)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('quotation_items')
                ->whereColumn('quotation_id', 'quotations.id'))
            ->orderByDesc('sr_no')->get(['id', 'sr_no', 'quotation_no', 'quotation_date', 'status']));
    }

    public function open(int $project)
    {
        $this->owned('projects')->where('id', $project)->firstOrFail();

        return to_route('ps.projects.quotations', $project);
    }

    public function edit(int $quotation)
    {
        $quote = $this->owned('quotations')->where('id', $quotation)->firstOrFail();

        return to_route('ps.projects.quotations', ['project' => $quote->project_id, 'quotation_id' => $quote->id]);
    }

    private function validated(Request $request, iterable $existing = [], ?int $lockedPad = null, bool $allowEmpty = false): array
    {
        $exists = fn ($table) => Rule::exists($table, 'id')->where('company_id', auth()->user()->company_id);
        $data = $request->validate([
            'letterpad_id' => ['required', 'integer', $lockedPad ? $exists('cb_letterpads')->where('id', $lockedPad) : $exists('cb_letterpads')->where('status', 1)],
            'items' => ['present', 'array',  $allowEmpty ? 'min:0' : 'min:1'],
            'items.*' => ['array:category_id,custom_category_name,unit_id,price'],
            'items.*.category_id' => ['nullable', 'integer', $exists('cs_categories')],
            'items.*.custom_category_name' => ['nullable', 'required_without:items.*.category_id', 'string', 'max:255'],
            'items.*.unit_id' => ['required', 'integer', $exists('cs_units')],
            'items.*.price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ]);

        $categories = $this->owned('cs_categories')->pluck('name', 'id');
        $byName = [];
        foreach ($categories as $id => $name) {
            $byName[Str::lower(Str::squish($name))] ??= $id;
        }
        $seen = [];
        foreach ($existing as $row) {
            $name = $categories[$row->category_id] ?? $row->custom_category_name ?? '';
            $seen[Str::lower(Str::squish($name))] = true;
        }
        foreach ($data['items'] as $index => &$item) {
            $name = Str::squish($categories[$item['category_id'] ?? null] ?? $item['custom_category_name'] ?? '');
            $key = Str::lower($name);
            if ($key === '' || isset($seen[$key])) {
                throw ValidationException::withMessages(["items.$index.category_id" => 'Choose a distinct category for each rate.']);
            }
            $seen[$key] = true;
            $item['category_id'] = $byName[$key] ?? null;
            $item['custom_category_name'] = $item['category_id'] ? null : $name;
        }
        unset($item);

        return $data;
    }

    // Compare complete rate sheets independently of row order and decimal padding.
    private function rates(iterable $items): array
    {
        $rates = [];
        foreach ($items as $item) {
            $item = (array) $item;
            $rates[] = [
                $this->categoryKey($item),
                (int) $item['unit_id'], number_format((float) $item['price'], 2, '.', ''),
            ];
        }
        sort($rates);

        return $rates;
    }

    private function categoryKey(array $item): string
    {
        return isset($item['category_id']) ? 'id:'.$item['category_id'] : 'custom:'.$item['custom_category_name'];
    }

    private function categoryKeys(iterable $items): array
    {
        $keys = [];
        foreach ($items as $item) {
            $item = (array) $item;
            $keys[] = $this->categoryKey($item);
        }
        sort($keys, SORT_STRING);

        return $keys;
    }

    private function insertItems(int $id, iterable $items): void
    {
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                'quotation_id' => $id,
                'category_id' => $item['category_id'] ?? null,
                'custom_category_name' => $item['custom_category_name'] ?? null,
                'unit_id' => $item['unit_id'],
                'price' => $item['price'],
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        DB::table('quotation_items')->insert($rows);
    }

    // All writers lock the same company-owned project before reading the latest revision.
    private function lockProject(int $project): int
    {
        $this->owned('projects')->lockForUpdate()->where('id', $project)->firstOrFail();

        return (int) $this->versions($project)->lockForUpdate()->orderByDesc('sr_no')->value('sr_no');
    }

    private function createDraft(int $project, int $sr, int $letterpad, iterable $items)
    {
        $id = DB::table('quotations')->insertGetId([
            'company_id' => auth()->user()->company_id, 'project_id' => $project,
            'sr_no' => $sr, 'letterpad_id' => $letterpad, 'status' => 'draft',
            'quotation_no' => "Q-{$project}-{$sr}", 'quotation_date' => today()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->insertItems($id, $items);

        return $this->saved($project, $id, "Saved SR No. #{$sr}.");
    }

    public function storeDraft(Request $request, int $project)
    {
        $data = $request->has('items') ? $this->validated($request)
            : $request->validate(['letterpad_id' => ['required', 'integer', 'min:1']]);

        return DB::transaction(function () use ($project, $data) {
            $next = $this->lockProject($project) + 1;
            abort_if($next > 1, 409, 'A quotation already exists. Reopen it to revise the rates.');
            $pad = $this->owned('cb_letterpads')->where('status', 1)
                ->where('id', $data['letterpad_id'])->sharedLock()->first();
            if (!$pad) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'letterpad_id' => 'Select an active letterpad for your company.',
                ]);
            }

            return $this->createDraft($project, $next, $pad->id, $data['items'] ?? []);
        });
    }

    public function store(Request $request)
    {
        $project = $request->validate(['project_id' => 'required|integer'])['project_id'];
        $data = $this->validated($request);

        return DB::transaction(function () use ($project, $data) {
            abort_if($this->lockProject($project) > 0, 409, 'Open the existing quotation to revise the rates.');

            return $this->createDraft($project, 1, $data['letterpad_id'], $data['items']);
        });
    }

    public function revise(int $quotation)
    {
        return DB::transaction(function () use ($quotation) {
            $project = $this->owned('quotations')->where('id', $quotation)->firstOrFail()->project_id;
            $next = $this->lockProject($project) + 1;
            $source = $this->versions($project)->where('id', $quotation)->lockForUpdate()->firstOrFail();
            $this->owned('cb_letterpads')->where('id', $source->letterpad_id)->firstOrFail();
            $items = $this->items($source->id)->orderBy('id')->lockForUpdate()
                ->get(['category_id', 'custom_category_name', 'unit_id', 'price'])
                ->map(fn ($item) => (array) $item);

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Select a revision with saved rates to copy.']);
            }

            // createDraft inserts every source row with the new ID, then reloads the selected revision.
            return $this->createDraft($source->project_id, $next, $source->letterpad_id, $items);
        });
    }

    public function update(Request $request, int $quotation)
    {
        $source = $this->owned('quotations')->where('id', $quotation)->firstOrFail();
        return DB::transaction(function () use ($source, $request) {
            $latest = $this->lockProject($source->project_id);
            $draft = $this->versions($source->project_id)->where('id', $source->id);
            $quote = (clone $draft)->lockForUpdate()->firstOrFail();
            $saved = $this->items($quote->id)->get();
            if ($request->boolean('append_only')) {
                abort_unless((int) $quote->sr_no === 1 && $saved->isNotEmpty(),
                    409, 'Only saved SR #1 accepts append-only changes.');
                $removed = $request->validate([
                    'remove_ids' => ['sometimes', 'array'],
                    'remove_ids.*' => ['integer', 'distinct', 'min:1'],
                ])['remove_ids'] ?? [];
                if ($removed) {
                    abort_if($latest !== 1 || $this->owned('cb_bills')->where('quotation_id', $quote->id)->exists(),
                        422, 'Saved categories cannot be removed from historical or billed revisions.');
                    abort_if(array_diff($removed, $saved->pluck('id')->all()), 409, 'Reload the quotation before removing categories.');
                    $saved = $saved->whereNotIn('id', $removed);
                }
                $data = $this->validated($request, $saved, $quote->letterpad_id, (bool) $removed);
                if ($removed) {
                    $this->items($quote->id)->whereIn('id', $removed)->delete();
                }
                if ($data['items']) {
                    $this->insertItems($quote->id, $data['items']);
                }

                return $this->saved($quote->project_id, $quote->id, 'SR #1 categories saved.');
            }

            abort_if((int) $quote->sr_no !== $latest, 409, 'A newer revision exists. Open the latest revision before saving.');
            $data = $this->validated($request, [], $latest > 1 ? $quote->letterpad_id : null);
            if ($latest > 1 && ($quote->letterpad_id != $data['letterpad_id']
                || array_diff($this->categoryKeys($saved), $this->categoryKeys($data['items'])))) {
                throw ValidationException::withMessages(['items' => 'Keep the existing categories and letterpad when adding rates.']);
            }
            $changed = $this->rates($saved) !== $this->rates($data['items']);
            $padChanged = $quote->letterpad_id != $data['letterpad_id'];
            if ($latest === 1 && $saved->isNotEmpty() && ($changed || $padChanged)) {
                throw ValidationException::withMessages(['items' => 'Saved SR #1 rates are locked. Use New Revision to edit prices.']);
            }
            if ($changed || $padChanged) {
                $draft->update(['letterpad_id' => $data['letterpad_id'], 'updated_at' => now()]);
                $existing = $saved->keyBy(fn ($row) => $this->categoryKey((array) $row));
                $added = [];
                foreach ($data['items'] as $item) {
                    $row = $existing->get($this->categoryKey($item));
                    if (!$row) {
                        $added[] = $item;
                        continue;
                    }
                    $this->items($quote->id)->where('id', $row->id)->update([
                        'unit_id' => $item['unit_id'], 'price' => $item['price'], 'updated_at' => now(),
                    ]);
                }
                if ($added) {
                    $this->insertItems($quote->id, $added);
                }
            }

            return $this->saved($quote->project_id, $quote->id, 'Quotation saved.');
        });
    }

    public function destroy(int $quotation)
    {
        $project = $this->owned('quotations')->where('id', $quotation)->firstOrFail()->project_id;

        return DB::transaction(function () use ($project, $quotation) {
            $this->lockProject($project);
            $revision = $this->versions($project)->where('id', $quotation);
            $quote = (clone $revision)->lockForUpdate()->firstOrFail();
            if ($this->owned('cb_bills')->where('quotation_id', $quote->id)->exists()) {
                return response()->json([
                    'message' => 'Cannot delete this revision because it is used in existing bills.',
                ], 422);
            }

            $this->items($quote->id)->delete();
            $revision->delete();

            return response()->json([
                'success' => true,
                'message' => 'Deleted SR No. #'.$quote->sr_no.'.',
            ] + $this->quotationData($project, null));
        }, 3);
    }
}
