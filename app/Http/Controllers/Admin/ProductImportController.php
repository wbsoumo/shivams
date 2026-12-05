<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use App\Models\ProductImportItem;
use App\Models\ProductUpdateLog;
use App\Services\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductImportController extends Controller
{
    public function __construct(public ProductImportService $importService) {}

    /**
     * Show Bulk Import & Price List Upload page.
     */
    public function index(): View
    {
        $recentBatches = ImportBatch::query()
            ->with('uploader')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.imports.index', [
            'recentBatches' => $recentBatches,
        ]);
    }

    /**
     * Parse uploaded CSV/XLSX and render Validation Preview & Error Report before staging.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
            'import_mode' => ['required', 'in:mixed,price_update'],
            'verify_by' => ['nullable', 'in:sku,model_number'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $verifyBy = $validated['verify_by'] ?? 'sku';

        $preview = $this->importService->parseAndValidate(
            $request->file('file'),
            $validated['import_mode'],
            $verifyBy
        );

        $token = Str::random(24);
        Cache::put('import_preview_'.$token, [
            'preview' => $preview,
            'notes' => $validated['notes'] ?? null,
        ], now()->addMinutes(45));

        return view('admin.imports.preview', [
            'preview' => $preview,
            'notes' => $validated['notes'] ?? null,
            'token' => $token,
        ]);
    }

    /**
     * Confirm validated preview and stage selected rows & columns into Pending Review queue.
     */
    public function confirmStage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'selection_submitted' => ['nullable', 'boolean'],
            'selected_rows' => ['nullable', 'array'],
            'selected_rows.*' => ['integer', 'min:1'],
            'selected_fields' => ['nullable', 'array'],
            'selected_fields.*' => ['string'],
        ]);

        $cached = Cache::pull('import_preview_'.$validated['token']);
        if (! is_array($cached) || empty($cached['preview'])) {
            return redirect()->route('admin.imports.index')
                ->with('error', 'Upload preview expired. Please upload the file again.');
        }

        $preview = $cached['preview'];
        $hasValidRows = ($preview['valid_count'] ?? 0) > 0;
        $selectionSubmitted = $request->boolean('selection_submitted');

        $selectedRows = ($selectionSubmitted && $hasValidRows)
            ? array_values(array_map('intval', $validated['selected_rows'] ?? []))
            : null;
        $selectedFields = ($selectionSubmitted && $hasValidRows)
            ? array_values($validated['selected_fields'] ?? [])
            : null;

        if ($selectionSubmitted && $hasValidRows && ($selectedRows === [] || $selectedFields === [])) {
            Cache::put('import_preview_'.$validated['token'], $cached, now()->addMinutes(45));

            return redirect()->route('admin.imports.index')
                ->with('error', 'Please keep at least one row and one field column selected before sending for review.');
        }

        $batch = $this->importService->stageToPendingReview(
            $preview,
            Auth::user(),
            $cached['notes'] ?? null,
            $selectedRows,
            $selectedFields
        );

        if ($batch->valid_rows === 0) {
            return redirect()->route('admin.imports.history')
                ->with('error', 'Batch '.$batch->batch_code.' had 0 valid rows and was logged with error details.');
        }

        return redirect()->route('admin.imports.pending', ['batch_id' => $batch->id])
            ->with('success', 'Batch '.$batch->batch_code.' staged into Pending Review ('.$batch->valid_rows.' items). Review and approve changes to publish.');
    }

    /**
     * Pending Review queue showing Old vs New values & price changes.
     */
    public function pendingReviews(Request $request): View
    {
        $query = ProductImportItem::query()
            ->where('status', 'pending')
            ->with(['batch', 'product.category']);

        if ($request->filled('batch_id')) {
            $query->where('import_batch_id', $request->integer('batch_id'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where('sku', 'like', "%{$term}%");
        }

        $items = $query->orderByDesc('id')->paginate(30)->withQueryString();
        $pendingBatches = ImportBatch::query()
            ->whereIn('status', ['pending_review', 'partially_approved'])
            ->latest()
            ->get();

        return view('admin.imports.pending', [
            'items' => $items,
            'pendingBatches' => $pendingBatches,
        ]);
    }

    /**
     * Approve selected pending items or a single item.
     */
    public function approve(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:product_import_items,id'],
        ]);

        $count = $this->importService->approveItems($validated['item_ids'], Auth::user());

        return back()->with('success', $count.' product change(s) approved and published live (backup snapshot saved).');
    }

    /**
     * Reject selected pending items.
     */
    public function reject(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:product_import_items,id'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $count = $this->importService->rejectItems(
            $validated['item_ids'],
            Auth::user(),
            $validated['rejection_reason'] ?? null
        );

        return back()->with('success', $count.' pending change(s) rejected.');
    }

    /**
     * Approve entire batch.
     */
    public function approveBatch(ImportBatch $batch): RedirectResponse
    {
        $pendingIds = $batch->items()->where('status', 'pending')->pluck('id')->all();
        if ($pendingIds === []) {
            return back()->with('info', 'No pending items left in this batch.');
        }

        $count = $this->importService->approveItems($pendingIds, Auth::user());

        return back()->with('success', 'Approved '.$count.' item(s) from batch '.$batch->batch_code.'.');
    }

    /**
     * Reject entire batch.
     */
    public function rejectBatch(ImportBatch $batch): RedirectResponse
    {
        $pendingIds = $batch->items()->where('status', 'pending')->pluck('id')->all();
        if ($pendingIds === []) {
            return back()->with('info', 'No pending items left in this batch.');
        }

        $count = $this->importService->rejectItems($pendingIds, Auth::user(), 'Rejected whole batch');

        return back()->with('success', 'Rejected '.$count.' item(s) from batch '.$batch->batch_code.'.');
    }

    /**
     * Import History & Backup/Rollback center.
     */
    public function history(): View
    {
        $batches = ImportBatch::query()
            ->with(['uploader', 'reviewer', 'rollbackUser'])
            ->latest()
            ->paginate(20);

        return view('admin.imports.history', [
            'batches' => $batches,
        ]);
    }

    /**
     * Show detailed breakdown of a single import batch (items + error report).
     */
    public function showBatch(ImportBatch $batch): View
    {
        $batch->load(['uploader', 'reviewer', 'rollbackUser']);
        $items = $batch->items()->with('product')->paginate(30);

        return view('admin.imports.show', [
            'batch' => $batch,
            'items' => $items,
        ]);
    }

    /**
     * Rollback an approved import batch back to its pre-batch price/data snapshot.
     */
    public function rollback(ImportBatch $batch): RedirectResponse
    {
        if (! in_array($batch->status, ['approved', 'partially_approved'], true)) {
            return back()->with('error', 'Only approved batches can be rolled back.');
        }

        $restored = $this->importService->rollbackBatch($batch, Auth::user());

        return back()->with('success', 'Batch '.$batch->batch_code.' rolled back! Restored '.$restored.' product record(s) from backup.');
    }

    /**
     * Product Update Logs audit trail.
     */
    public function logs(Request $request): View
    {
        $query = ProductUpdateLog::query()->with(['product', 'user', 'batch']);

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where('sku', 'like', "%{$term}%");
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        $logs = $query->latest()->paginate(30)->withQueryString();

        return view('admin.imports.logs', [
            'logs' => $logs,
        ]);
    }

    /**
     * Download sample XLSX or CSV file.
     */
    public function downloadSample(string $format = 'xlsx'): BinaryFileResponse
    {
        $cleanFormat = in_array($format, ['csv', 'xlsx'], true) ? $format : 'xlsx';
        $path = $this->importService->writeSampleFile($cleanFormat);

        return response()->download($path, 'shivams-products-sample.'.$cleanFormat)->deleteFileAfterSend(true);
    }
}
