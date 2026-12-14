<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsDashboardService;
use App\Services\AnalyticsExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnalyticsController extends Controller
{
    public function __construct(
        public AnalyticsDashboardService $dashboardService,
        public AnalyticsExportService $exportService
    ) {}

    /**
     * Render Power BI-style Website Analytics dashboard with India map, trends & Add-On Data explorer.
     */
    public function index(Request $request): View
    {
        $filters = $this->dashboardService->resolveFilters($request->all());
        $data = $this->dashboardService->buildDashboardData($filters);

        $mapPath = public_path('data/india-states-map.json');
        $indiaMap = File::exists($mapPath)
            ? json_decode((string) File::get($mapPath), true)
            : ['viewBox' => '0 0 600 660', 'bounds' => ['minLon' => 68.0, 'maxLon' => 97.6, 'minLat' => 6.5, 'maxLat' => 37.2, 'padX' => 20, 'padY' => 20, 'width' => 560, 'height' => 620], 'states' => []];

        return view('admin.analytics.index', [
            'data' => $data,
            'filters' => $filters,
            'indiaMap' => $indiaMap,
            'addonDefinitions' => AnalyticsDashboardService::ADDON_DATASETS,
            'exportFormats' => AnalyticsExportService::SUPPORTED_FORMATS,
        ]);
    }

    /**
     * Export filtered analytics (including selected Add-On datasets) in Excel, CSV, PDF, XLS, or JSON.
     */
    public function export(Request $request): Response|BinaryFileResponse
    {
        $allowedFormats = array_keys(AnalyticsExportService::SUPPORTED_FORMATS);
        $validated = $request->validate([
            'format' => ['required', 'string', Rule::in($allowedFormats)],
            'range' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'state' => ['nullable', 'string', 'max:80'],
            'device' => ['nullable', 'string', 'max:20'],
            'user_id' => ['nullable', 'string', 'max:20'],
            'visitor_id' => ['nullable', 'string', 'max:64'],
            'granularity' => ['nullable', 'in:daily,weekly,monthly'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['string'],
            'include_all_addons' => ['nullable', 'boolean'],
        ]);

        $filters = $this->dashboardService->resolveFilters($validated);
        $includeAllAddons = $request->boolean('include_all_addons');
        $data = $this->dashboardService->buildDashboardData($filters, $includeAllAddons);

        $format = $validated['format'];
        $stateSlug = $filters['state'] !== '' ? '-'.Str::slug($filters['state']) : '';
        $baseName = 'shivams-analytics-'.$filters['start_date'].'-to-'.$filters['end_date'].$stateSlug;
        $downloadName = $baseName.'.'.AnalyticsExportService::SUPPORTED_FORMATS[$format]['extension'];

        if ($format === 'json') {
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';

            return response($json, 200, [
                'Content-Type' => AnalyticsExportService::SUPPORTED_FORMATS['json']['mime'],
                'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
            ]);
        }

        if ($format === 'pdf') {
            $pdfBytes = $this->exportService->renderPdfBytes($data);

            return response($pdfBytes, 200, [
                'Content-Type' => AnalyticsExportService::SUPPORTED_FORMATS['pdf']['mime'],
                'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
            ]);
        }

        $tempPath = $this->exportService->writeSpreadsheetFile($data, $format);

        return response()->download($tempPath, $downloadName, [
            'Content-Type' => AnalyticsExportService::SUPPORTED_FORMATS[$format]['mime'],
        ])->deleteFileAfterSend(true);
    }
}
