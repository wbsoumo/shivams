@extends('layouts.admin')

@section('title', 'Website Analytics')
@section('page_title', 'Website Analytics & BI Center')
@section('page_subtitle', 'Real-time visitors, India state heatmap, device insights, product demand & user activity explorer')

@section('page_actions')
    <button type="button" class="btn btn-sm btn-purple-soft font-weight-bold" data-toggle="modal" data-target="#shvAddOnDataModal">
        <i class="fas fa-plus-circle mr-1"></i>
        <span>Add-On Data</span>
        @if(count($filters['addons']) > 0)
            <span class="badge badge-light ml-1">{{ count($filters['addons']) }}</span>
        @endif
    </button>

    <div class="btn-group">
        <a href="{{ route('admin.analytics.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
           class="btn btn-sm btn-shivam font-weight-bold">
            <i class="fas fa-file-excel mr-1"></i> Export Excel
        </a>
        <button type="button" class="btn btn-sm btn-dark dropdown-toggle font-weight-bold" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span>Export As</span>
        </button>
        <div class="dropdown-menu dropdown-menu-right shadow-sm">
            <div class="dropdown-header small text-muted">Current Dashboard View</div>
            @foreach($exportFormats as $fmtKey => $fmtMeta)
                <a class="dropdown-item small d-flex align-items-center" style="gap: 8px;"
                   href="{{ route('admin.analytics.export', array_merge(request()->query(), ['format' => $fmtKey])) }}">
                    <i class="fas {{ $fmtKey === 'pdf' ? 'fa-file-pdf text-danger' : ($fmtKey === 'csv' ? 'fa-file-csv text-primary' : ($fmtKey === 'json' ? 'fa-code text-purple' : 'fa-file-excel text-success')) }}"></i>
                    <span>{{ $fmtMeta['label'] }}</span>
                </a>
            @endforeach
            <div class="dropdown-divider"></div>
            <div class="dropdown-header small text-muted">Full BI Pack (Include All Add-On Data)</div>
            <a class="dropdown-item small font-weight-bold text-danger"
               href="{{ route('admin.analytics.export', array_merge(request()->query(), ['format' => 'xlsx', 'include_all_addons' => 1])) }}">
                <i class="fas fa-layer-group mr-2"></i> Full Excel Workbook (.xlsx)
            </a>
            <a class="dropdown-item small font-weight-bold text-dark"
               href="{{ route('admin.analytics.export', array_merge(request()->query(), ['format' => 'pdf', 'include_all_addons' => 1])) }}">
                <i class="fas fa-file-pdf mr-2 text-danger"></i> Full Executive PDF (.pdf)
            </a>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .shv-bi-slicer-bar {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        padding: 12px 14px;
        box-shadow: 0 4px 14px rgba(17, 24, 39, 0.04);
    }
    .shv-range-pills .btn {
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
    }
    .shv-bi-kpi {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        padding: 14px 16px;
        height: 100%;
        box-shadow: 0 4px 14px rgba(17, 24, 39, 0.03);
    }
    .shv-bi-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6B7280;
    }
    .shv-bi-kpi-val {
        font-size: 24px;
        font-weight: 800;
        color: #111827;
        line-height: 1.15;
        margin-top: 4px;
    }
    .shv-bi-kpi-sub {
        font-size: 11.5px;
        color: #6B7280;
        margin-top: 4px;
    }
    .shv-india-map-wrap {
        position: relative;
        background: linear-gradient(180deg, #F8FAFC 0%, #FFFFFF 100%);
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 8px;
        overflow: hidden;
    }
    .shv-india-svg {
        width: 100%;
        max-height: 430px;
        height: auto;
        display: block;
    }
    .shv-india-state {
        stroke: #CBD5E1;
        stroke-width: 0.9;
        cursor: pointer;
        transition: fill 0.15s ease, stroke 0.15s ease;
    }
    .shv-india-state:hover {
        stroke: #111827;
        stroke-width: 1.5;
    }
    .shv-india-state.is-selected {
        stroke: #991B1B;
        stroke-width: 2;
    }
    .shv-map-point-ring {
        fill: rgba(217, 30, 42, 0.22);
        pointer-events: none;
    }
    .shv-map-point {
        fill: #D91E2A;
        stroke: #FFFFFF;
        stroke-width: 1.5;
        cursor: pointer;
    }
    .shv-map-tooltip {
        position: absolute;
        pointer-events: none;
        background: rgba(17, 24, 39, 0.94);
        color: #FFFFFF;
        padding: 7px 10px;
        border-radius: 8px;
        font-size: 11.5px;
        z-index: 30;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
        min-width: 140px;
    }
    .shv-trend-svg {
        width: 100%;
        height: 240px;
        display: block;
    }
    .shv-addon-tile {
        border: 1.5px solid #E5E7EB;
        border-radius: 12px;
        padding: 12px;
        cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .shv-addon-tile:hover {
        border-color: #D91E2A;
        background: #FFF9F9;
    }
</style>
@endpush

@section('content')
    @php
        $kpis = $data['kpis'];
        $trend = $data['trend'];
        $devices = $data['devices'];
        $indiaStates = $data['india_states'];
        $indiaPoints = $data['india_points'];
        $unknownLocation = $data['unknown_location'] ?? null;
        $topPages = $data['top_pages'];
        $topProducts = $data['top_products'];
        $addons = $data['addons'];
        $stateStatsMap = collect($indiaStates)->keyBy('state');
        $maxStateVisitors = max(1, (int) collect($indiaStates)->max('visitors'));
        $maxPointVisitors = max(1, (int) collect($indiaPoints)->max('visitors'));
        $bounds = $indiaMap['bounds'] ?? ['minLon' => 68.0, 'maxLon' => 97.6, 'minLat' => 6.5, 'maxLat' => 37.2, 'padX' => 20, 'padY' => 20, 'width' => 560, 'height' => 620];
    @endphp

    <!-- Power BI Top Slicer / Filter Bar -->
    <form id="shvAnalyticsFilterForm" method="GET" action="{{ route('admin.analytics.index') }}" class="shv-bi-slicer-bar mb-3">
        @foreach($filters['addons'] as $activeAddon)
            <input type="hidden" name="addons[]" value="{{ $activeAddon }}" class="shv-active-addon-input">
        @endforeach
        @if($filters['visitor_id'] !== '')
            <input type="hidden" name="visitor_id" value="{{ $filters['visitor_id'] }}" id="shvVisitorIdFilter">
        @endif

        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap: 10px;">
            <div class="shv-range-pills d-flex flex-wrap align-items-center" style="gap: 6px;">
                @foreach(['today' => 'Today', 'weekly' => 'Weekly (7D)', 'monthly' => 'Monthly (30D)', 'quarterly' => '90 Days', 'custom' => 'Custom Dates'] as $rKey => $rLabel)
                    <button type="button" class="btn btn-sm shv-range-btn {{ $filters['range'] === $rKey ? 'btn-shivam' : 'btn-light border text-dark' }}" data-range="{{ $rKey }}">
                        {{ $rLabel }}
                    </button>
                @endforeach
                <input type="hidden" name="range" id="shvRangeInput" value="{{ $filters['range'] }}">
            </div>

            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <input type="date" name="start_date" id="shvStartDate" value="{{ $filters['start_date'] }}" class="form-control form-control-sm" style="width: 140px;" aria-label="Start Date">
                    <span class="small text-muted">to</span>
                    <input type="date" name="end_date" id="shvEndDate" value="{{ $filters['end_date'] }}" class="form-control form-control-sm" style="width: 140px;" aria-label="End Date">
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <div style="flex: 1 1 180px; max-width: 230px;">
                <select name="state" id="shvStateFilterSelect" class="form-control form-control-sm" aria-label="Filter by Indian State">
                    <option value="">All India States</option>
                    @foreach($data['available_states'] as $stName)
                        <option value="{{ $stName }}" {{ $filters['state'] === $stName ? 'selected' : '' }}>
                            {{ $stName }} @if($stateStatsMap->has($stName)) ({{ $stateStatsMap->get($stName)['visitors'] }}) @endif
                        </option>
                    @endforeach
                    @if($unknownLocation || $filters['state'] === '__unknown__')
                        <option value="__unknown__" {{ $filters['state'] === '__unknown__' ? 'selected' : '' }}>
                            Unknown / Outside India @if($unknownLocation) ({{ $unknownLocation['visitors'] }}) @endif
                        </option>
                    @endif
                </select>
            </div>

            <div style="flex: 0 1 150px;">
                <select name="device" class="form-control form-control-sm" aria-label="Filter by Device">
                    <option value="">All Devices</option>
                    <option value="desktop" {{ $filters['device'] === 'desktop' ? 'selected' : '' }}>Desktop</option>
                    <option value="mobile" {{ $filters['device'] === 'mobile' ? 'selected' : '' }}>Mobile</option>
                    <option value="tablet" {{ $filters['device'] === 'tablet' ? 'selected' : '' }}>Tablet</option>
                </select>
            </div>

            <div style="flex: 1 1 180px; max-width: 240px;">
                <select name="user_id" class="form-control form-control-sm" aria-label="Filter by User">
                    <option value="">All Users &amp; Guests</option>
                    @foreach($data['tracked_users'] as $u)
                        <option value="{{ $u->id }}" {{ (string) $filters['user_id'] === (string) $u->id ? 'selected' : '' }}>
                            {{ $u->name }} {{ $u->mobile ? '('.$u->mobile.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="flex: 0 1 140px;">
                <select name="granularity" class="form-control form-control-sm" aria-label="Chart Granularity">
                    <option value="daily" {{ $filters['granularity'] === 'daily' ? 'selected' : '' }}>Daily Trend</option>
                    <option value="weekly" {{ $filters['granularity'] === 'weekly' ? 'selected' : '' }}>Weekly Trend</option>
                    <option value="monthly" {{ $filters['granularity'] === 'monthly' ? 'selected' : '' }}>Monthly Trend</option>
                </select>
            </div>

            <button type="submit" class="btn btn-sm btn-dark">Apply</button>
            <a href="{{ route('admin.analytics.index') }}" class="btn btn-sm btn-light border">Reset</a>

            @if($filters['state'] !== '' || $filters['visitor_id'] !== '')
                <span class="badge badge-soft-danger px-2 py-1 ml-auto">
                    @if($filters['state'] !== '') State: {{ $filters['state'] === '__unknown__' ? 'Unknown / Outside India' : $filters['state'] }} @endif
                    @if($filters['visitor_id'] !== '') Visitor: #{{ substr($filters['visitor_id'], 0, 8) }} @endif
                </span>
            @endif
        </div>
    </form>

    <!-- Row 1: 6 Core Power BI KPIs -->
    <div class="row mb-3">
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label d-flex align-items-center" style="gap: 6px;">
                    <span class="shv-live-dot" aria-hidden="true"></span> Live Now
                </div>
                <div class="shv-bi-kpi-val text-success tabular-nums" id="shvAnalyticsLiveNow">{{ $kpis['live_visitors'] }}</div>
                <div class="shv-bi-kpi-sub">Active in last 3 min</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label">Unique Visitors</div>
                <div class="shv-bi-kpi-val tabular-nums">{{ number_format($kpis['unique_visitors']) }}</div>
                <div class="shv-bi-kpi-sub">
                    Bounce: {{ $kpis['bounce_rate_pct'] }}%
                    @if(($kpis['unverified_hits_excluded'] ?? 0) > 0)
                        · {{ $kpis['unverified_hits_excluded'] }} bot hits filtered
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label">Page Views</div>
                <div class="shv-bi-kpi-val text-danger tabular-nums">{{ number_format($kpis['total_views']) }}</div>
                <div class="shv-bi-kpi-sub">{{ $filters['start_date'] }} → {{ $filters['end_date'] }}</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label">Avg Time / View</div>
                <div class="shv-bi-kpi-val tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($kpis['avg_duration_seconds']) }}</div>
                <div class="shv-bi-kpi-sub">Total: {{ \App\Services\AnalyticsDashboardService::formatDuration($kpis['total_duration_seconds']) }}</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label">Mobile / Desktop</div>
                <div class="shv-bi-kpi-val tabular-nums" style="font-size: 19px;">{{ $kpis['mobile_pct'] }}% / {{ $kpis['desktop_pct'] }}%</div>
                <div class="shv-bi-kpi-sub">{{ $kpis['mobile_visitors'] }} mob · {{ $kpis['desktop_visitors'] }} dsk visitors</div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6 mb-2">
            <div class="shv-bi-kpi">
                <div class="shv-bi-kpi-label">Users &amp; Orders</div>
                <div class="shv-bi-kpi-val tabular-nums" style="color: #5B21B6;">{{ $kpis['logged_in_users'] }} <small class="text-muted" style="font-size: 13px;">/ {{ $kpis['orders_count'] }} ord</small></div>
                <div class="shv-bi-kpi-sub">Logged-in active / orders</div>
            </div>
        </div>
    </div>

    <!-- Row 2: Traffic Trend Chart + Device & Platform Breakdown -->
    <div class="row mb-3">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="fas fa-chart-area text-danger"></i> Visitor &amp; Page View Trend ({{ ucfirst($filters['granularity']) }})</h3>
                    <div class="small text-muted">
                        <span class="mr-3"><span style="display:inline-block;width:10px;height:10px;background:#FCA5A5;border-radius:2px;"></span> Page Views</span>
                        <span><span style="display:inline-block;width:10px;height:10px;background:#5B21B6;border-radius:50%;"></span> Unique Visitors</span>
                    </div>
                </div>
                <div class="card-body position-relative">
                    @php
                        $trendCount = max(1, count($trend));
                        $maxTrendY = max(1, (int) collect($trend)->max('views'), (int) collect($trend)->max('visitors'));
                        $svgW = 720;
                        $svgH = 220;
                        $padL = 36;
                        $padR = 16;
                        $padT = 16;
                        $padB = 34;
                        $plotW = $svgW - $padL - $padR;
                        $plotH = $svgH - $padT - $padB;
                        $stepX = $plotW / $trendCount;
                        $barW = max(6, min(28, $stepX * 0.52));
                        $linePts = [];
                    @endphp
                    <svg class="shv-trend-svg" viewBox="0 0 {{ $svgW }} {{ $svgH }}" preserveAspectRatio="none" id="shvTrendSvg">
                        @for($g = 0; $g <= 4; $g++)
                            @php
                                $gy = $padT + ($plotH * ($g / 4));
                                $gVal = (int) round($maxTrendY * (1 - $g / 4));
                            @endphp
                            <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" stroke="#F1F5F9" stroke-width="1" />
                            <text x="{{ $padL - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" font-size="10" fill="#94A3B8">{{ $gVal }}</text>
                        @endfor

                        @foreach($trend as $idx => $pt)
                            @php
                                $cx = $padL + ($idx * $stepX) + ($stepX / 2);
                                $barH = ($pt['views'] / $maxTrendY) * $plotH;
                                $barY = $padT + $plotH - $barH;
                                $visY = $padT + $plotH - (($pt['visitors'] / $maxTrendY) * $plotH);
                                $linePts[] = round($cx, 1).','.round($visY, 1);
                                $showLabel = $trendCount <= 12 || $idx % max(1, (int) ceil($trendCount / 10)) === 0;
                            @endphp
                            <rect x="{{ round($cx - $barW / 2, 1) }}" y="{{ round($barY, 1) }}" width="{{ round($barW, 1) }}" height="{{ round(max(1, $barH), 1) }}"
                                  rx="3" fill="#FCA5A5" class="shv-trend-bar"
                                  data-label="{{ $pt['label'] }}" data-views="{{ $pt['views'] }}" data-visitors="{{ $pt['visitors'] }}" data-avg="{{ \App\Services\AnalyticsDashboardService::formatDuration($pt['avg_duration']) }}" />
                            @if($showLabel)
                                <text x="{{ round($cx, 1) }}" y="{{ $svgH - 10 }}" text-anchor="middle" font-size="10" fill="#64748B">{{ $pt['label'] }}</text>
                            @endif
                        @endforeach

                        @if(count($linePts) > 1)
                            <polyline fill="none" stroke="#5B21B6" stroke-width="2.4" stroke-linejoin="round" points="{{ implode(' ', $linePts) }}" />
                        @endif
                        @foreach($trend as $idx => $pt)
                            @php
                                $cx = $padL + ($idx * $stepX) + ($stepX / 2);
                                $visY = $padT + $plotH - (($pt['visitors'] / $maxTrendY) * $plotH);
                            @endphp
                            <circle cx="{{ round($cx, 1) }}" cy="{{ round($visY, 1) }}" r="3.5" fill="#5B21B6" stroke="#FFFFFF" stroke-width="1.2" />
                        @endforeach
                    </svg>
                    <div id="shvTrendTooltip" class="shv-map-tooltip d-none"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-desktop text-danger"></i> Device &amp; Platform Split</h3>
                </div>
                <div class="card-body">
                    @forelse($devices['breakdown'] as $dev)
                        @php
                            $barColor = match ($dev['device_key']) {
                                'mobile' => '#D91E2A',
                                'tablet' => '#D97706',
                                default => '#5B21B6',
                            };
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small font-weight-bold mb-1">
                                <span>
                                    <i class="fas {{ $dev['device_key'] === 'mobile' ? 'fa-mobile-alt' : ($dev['device_key'] === 'tablet' ? 'fa-tablet-alt' : 'fa-desktop') }} mr-1" style="color: {{ $barColor }};"></i>
                                    {{ $dev['device'] }}
                                </span>
                                <span class="tabular-nums">{{ $dev['visitors'] }} visitors ({{ $dev['pct'] }}%)</span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 999px; background: #F1F5F9;">
                                <div class="progress-bar" style="width: {{ min(100, $dev['pct']) }}%; background: {{ $barColor }}; border-radius: 999px;"></div>
                            </div>
                            <div class="small text-muted mt-1">{{ $dev['views'] }} views · Avg {{ \App\Services\AnalyticsDashboardService::formatDuration($dev['avg_duration']) }}</div>
                        </div>
                    @empty
                        <div class="text-muted small py-3 text-center">No device traffic recorded in this range yet.</div>
                    @endforelse

                    <hr class="my-2">
                    <div class="row small">
                        <div class="col-6">
                            <div class="font-weight-bold text-muted mb-1">Top Browsers</div>
                            @forelse($devices['browsers'] as $b)
                                <div class="d-flex justify-content-between"><span>{{ $b['name'] }}</span><strong>{{ $b['pct'] }}%</strong></div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </div>
                        <div class="col-6">
                            <div class="font-weight-bold text-muted mb-1">Top OS</div>
                            @forelse($devices['os'] as $o)
                                <div class="d-flex justify-content-between"><span>{{ $o['name'] }}</span><strong>{{ $o['pct'] }}%</strong></div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: Interactive India Visitor Map + State-Wise Breakdown -->
    <div class="row mb-3">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="fas fa-map-marked-alt text-danger"></i> India Visitor Map (Click State or Point to Filter)</h3>
                    @if($filters['state'] !== '')
                        <button type="button" class="btn btn-xs btn-outline-danger" id="shvClearMapState">Clear State</button>
                    @endif
                </div>
                <div class="card-body">
                    <div class="shv-india-map-wrap" id="shvIndiaMapWrap">
                        <svg class="shv-india-svg" viewBox="{{ $indiaMap['viewBox'] ?? '0 0 600 660' }}" id="shvIndiaSvg">
                            @foreach(($indiaMap['states'] ?? []) as $st)
                                @php
                                    $stStat = $stateStatsMap->get($st['name']);
                                    $stVis = (int) ($stStat['visitors'] ?? 0);
                                    $stViews = (int) ($stStat['views'] ?? 0);
                                    $stAvg = (int) ($stStat['avg_duration'] ?? 0);
                                    $ratio = $stVis > 0 ? ($stVis / $maxStateVisitors) : 0;
                                    $fill = '#F1F5F9';
                                    if ($filters['state'] === $st['name']) {
                                        $fill = '#FCA5A5';
                                    } elseif ($ratio > 0.65) {
                                        $fill = '#FECACA';
                                    } elseif ($ratio > 0.25) {
                                        $fill = '#FEE2E2';
                                    } elseif ($ratio > 0) {
                                        $fill = '#FFF1F2';
                                    }
                                @endphp
                                <path d="{{ $st['d'] }}"
                                      fill="{{ $fill }}"
                                      class="shv-india-state {{ $filters['state'] === $st['name'] ? 'is-selected' : '' }}"
                                      data-state="{{ $st['name'] }}"
                                      data-visitors="{{ $stVis }}"
                                      data-views="{{ $stViews }}"
                                      data-avg="{{ \App\Services\AnalyticsDashboardService::formatDuration($stAvg) }}" />
                            @endforeach

                            @foreach($indiaPoints as $pt)
                                @php
                                    $px = $bounds['padX'] + ((($pt['lon'] - $bounds['minLon']) / max(0.1, ($bounds['maxLon'] - $bounds['minLon']))) * $bounds['width']);
                                    $py = $bounds['padY'] + ((($bounds['maxLat'] - $pt['lat']) / max(0.1, ($bounds['maxLat'] - $bounds['minLat']))) * $bounds['height']);
                                    $px = max(10, min(590, round($px, 1)));
                                    $py = max(10, min(650, round($py, 1)));
                                    $r = round(4.5 + (($pt['visitors'] / $maxPointVisitors) * 8.5), 1);
                                @endphp
                                <g class="shv-map-point-group">
                                    <circle cx="{{ $px }}" cy="{{ $py }}" r="{{ round($r + 5, 1) }}" class="shv-map-point-ring" />
                                    <circle cx="{{ $px }}" cy="{{ $py }}" r="{{ $r }}"
                                            class="shv-map-point"
                                            data-state="{{ $pt['state'] }}"
                                            data-city="{{ $pt['city'] }}"
                                            data-visitors="{{ $pt['visitors'] }}"
                                            data-views="{{ $pt['views'] }}"
                                            data-avg="{{ \App\Services\AnalyticsDashboardService::formatDuration($pt['avg_duration']) }}" />
                                </g>
                            @endforeach
                        </svg>
                        <div id="shvMapTooltip" class="shv-map-tooltip d-none"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0"><i class="fas fa-map-pin text-danger"></i> State-Wise Visitors</h3>
                    <span class="small text-muted">
                        {{ count($indiaStates) }} Indian state(s)
                        @if($unknownLocation)
                            · +{{ $unknownLocation['visitors'] }} unresolved
                        @endif
                    </span>
                </div>
                <div class="card-body p-0 table-responsive" style="max-height: 465px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead>
                            <tr>
                                <th>State</th>
                                <th class="text-right">Visitors</th>
                                <th class="text-right">Views</th>
                                <th class="text-right">Avg Time</th>
                                <th class="text-right">Total Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($indiaStates as $stRow)
                                <tr class="shv-state-table-row {{ $filters['state'] === $stRow['state'] ? 'table-danger' : '' }}"
                                    data-state="{{ $stRow['state'] }}" style="cursor: pointer;">
                                    <td class="font-weight-bold text-dark">
                                        <i class="fas fa-dot-circle text-danger mr-1" style="font-size: 9px;"></i>
                                        {{ $stRow['state'] }}
                                    </td>
                                    <td class="text-right tabular-nums font-weight-bold">{{ $stRow['visitors'] }}</td>
                                    <td class="text-right tabular-nums">{{ $stRow['views'] }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($stRow['avg_duration']) }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($stRow['total_duration']) }}</td>
                                </tr>
                            @empty
                                @if(!$unknownLocation)
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            No Indian state location data recorded in this period yet. Live visitors automatically enrich state coordinates via heartbeat &amp; proxy headers.
                                        </td>
                                    </tr>
                                @endif
                            @endforelse
                            @if($unknownLocation)
                                <tr class="shv-state-table-row {{ $filters['state'] === '__unknown__' ? 'table-danger' : 'table-light' }}"
                                    data-state="__unknown__" style="cursor: pointer;">
                                    <td class="font-weight-bold text-secondary">
                                        <i class="fas fa-globe text-muted mr-1" style="font-size: 10px;"></i>
                                        {{ $unknownLocation['label'] }}
                                        <div class="font-weight-normal text-muted" style="font-size: 11px;">GeoIP pending / Outside India</div>
                                    </td>
                                    <td class="text-right tabular-nums font-weight-bold">{{ $unknownLocation['visitors'] }}</td>
                                    <td class="text-right tabular-nums">{{ $unknownLocation['views'] }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($unknownLocation['avg_duration']) }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($unknownLocation['total_duration']) }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 4: Most Visited Pages + Most Visited Products -->
    <div class="row mb-3">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-file-alt text-danger"></i> Most Visited Pages</h3>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead>
                            <tr>
                                <th>Page &amp; Path</th>
                                <th>Type</th>
                                <th class="text-right">Visitors</th>
                                <th class="text-right">Views</th>
                                <th class="text-right">Avg Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topPages as $pg)
                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ \Illuminate\Support\Str::limit($pg['title'], 38) }}</div>
                                        <code class="small">{{ \Illuminate\Support\Str::limit($pg['path'], 44) }}</code>
                                    </td>
                                    <td><span class="badge badge-light border">{{ $pg['page_type'] }}</span></td>
                                    <td class="text-right tabular-nums">{{ $pg['visitors'] }}</td>
                                    <td class="text-right tabular-nums font-weight-bold text-danger">{{ $pg['views'] }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($pg['avg_duration']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No page views recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-box-open text-danger"></i> Most Visited Products</h3>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover mb-0 small">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th class="text-right">Viewers</th>
                                <th class="text-right">Views</th>
                                <th class="text-right">Cart</th>
                                <th class="text-right">Avg Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProducts as $prod)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <img src="{{ $prod['image_url'] }}" alt="" class="rounded border bg-light" style="width: 32px; height: 32px; object-fit: contain;">
                                            <div>
                                                <div class="font-weight-bold text-dark">{{ \Illuminate\Support\Str::limit($prod['name'], 30) }}</div>
                                                <code class="small">{{ $prod['sku'] }}</code>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $prod['category'] }}</td>
                                    <td class="text-right tabular-nums">{{ $prod['viewers'] }}</td>
                                    <td class="text-right tabular-nums font-weight-bold text-danger">{{ $prod['views'] }}</td>
                                    <td class="text-right tabular-nums">{{ $prod['cart_adds'] }}</td>
                                    <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($prod['avg_duration']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No product page views recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Dynamic Add-On Data Panels (Added from + Add-On Data Modal) -->
    @if(count($addons) === 0)
        <div class="card border-dashed mb-3" style="border: 1.5px dashed #CBD5E1; background: #F8FAFC;">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between py-3" style="gap: 10px;">
                <div class="small text-muted">
                    <i class="fas fa-cubes text-purple mr-1"></i>
                    Want deeper insights like <strong>Most Ordered Products</strong>, <strong>Who Viewed Most Time</strong>, <strong>Which User Viewed Which Data</strong>, <strong>Category Demand</strong>, or <strong>Conversion Funnel</strong>?
                </div>
                <button type="button" class="btn btn-sm btn-purple-soft font-weight-bold" data-toggle="modal" data-target="#shvAddOnDataModal">
                    <i class="fas fa-plus-circle mr-1"></i> Add-On Data
                </button>
            </div>
        </div>
    @endif

    @if(isset($addons['most_ordered_products']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-shopping-bag text-danger"></i> Add-On: Most Ordered Products</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="most_ordered_products">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th class="text-right">Orders</th>
                            <th class="text-right">Qty Ordered</th>
                            <th class="text-right">Customers</th>
                            <th class="text-right">Views</th>
                            <th class="text-right">Order Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['most_ordered_products'] as $mop)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        <img src="{{ $mop['image_url'] }}" alt="" class="rounded border bg-light" style="width: 32px; height: 32px; object-fit: contain;">
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ \Illuminate\Support\Str::limit($mop['name'], 38) }}</div>
                                            <code class="small">{{ $mop['sku'] }}</code>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $mop['category'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold">{{ $mop['orders_count'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold text-danger">{{ number_format($mop['total_quantity']) }} {{ $mop['unit'] }}</td>
                                <td class="text-right tabular-nums">{{ $mop['customers_count'] }}</td>
                                <td class="text-right tabular-nums">{{ $mop['views_count'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold">₹{{ number_format($mop['total_value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-muted">No product orders recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($addons['top_time_users']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-stopwatch text-danger"></i> Add-On: Who Viewed Most Time</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="top_time_users">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>User / Visitor</th>
                            <th>Type</th>
                            <th>Contact / Shop</th>
                            <th class="text-right">Views</th>
                            <th class="text-right">Pages</th>
                            <th class="text-right">Total Time</th>
                            <th class="text-right">Avg Time</th>
                            <th>Device</th>
                            <th>Location</th>
                            <th>Last Active</th>
                            <th class="text-right">Drilldown</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['top_time_users'] as $uRow)
                            <tr>
                                <td class="font-weight-bold text-dark">{{ $uRow['display_name'] }}</td>
                                <td><span class="badge {{ $uRow['user_id'] ? 'badge-soft-purple' : 'badge-light border' }}">{{ $uRow['actor_type'] }}</span></td>
                                <td>{{ $uRow['contact'] }}</td>
                                <td class="text-right tabular-nums">{{ $uRow['views'] }}</td>
                                <td class="text-right tabular-nums">{{ $uRow['unique_pages'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold text-danger">{{ \App\Services\AnalyticsDashboardService::formatDuration($uRow['total_duration']) }}</td>
                                <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($uRow['avg_duration']) }}</td>
                                <td>{{ $uRow['device'] }}</td>
                                <td>{{ $uRow['location'] }}</td>
                                <td>{{ $uRow['last_seen'] }}</td>
                                <td class="text-right">
                                    <a href="{{ route('admin.analytics.index', array_merge(request()->query(), [
                                        'user_id' => $uRow['user_id'] ?: '',
                                        'visitor_id' => $uRow['user_id'] ? '' : $uRow['visitor_id'],
                                        'addons' => array_values(array_unique(array_merge($filters['addons'], ['top_time_users', 'user_activity']))),
                                    ])) }}" class="btn btn-xs btn-outline-dark">View Activity</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center py-4 text-muted">No engagement duration data recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($addons['user_activity']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-user-clock" style="color: #5B21B6;"></i> Add-On: User Activity Explorer (Which User / Which Data)</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="user_activity">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive" style="max-height: 420px; overflow-y: auto;">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User / Visitor</th>
                            <th>Action</th>
                            <th>Item / Page / Query Viewed</th>
                            <th>Category</th>
                            <th>Path</th>
                            <th>Device</th>
                            <th>State</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['user_activity'] as $act)
                            <tr>
                                <td class="text-nowrap">{{ $act['occurred_at'] }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $act['actor'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $act['actor_contact'] }}</div>
                                </td>
                                <td><span class="badge badge-light border">{{ $act['event_type'] }}</span></td>
                                <td class="font-weight-bold text-dark">
                                    {{ $act['event_label'] }}
                                    @if($act['product_sku']) <code class="ml-1">{{ $act['product_sku'] }}</code> @endif
                                </td>
                                <td>{{ $act['category'] }}</td>
                                <td><code>{{ \Illuminate\Support\Str::limit($act['path'], 36) }}</code></td>
                                <td>{{ $act['device'] }}</td>
                                <td>{{ $act['state'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No user activity events match the active filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="row">
        @if(isset($addons['category_interest']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-layer-group text-info"></i> Add-On: Category Interest</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="category_interest">&times; Remove</button>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead><tr><th>Category</th><th class="text-right">Visitors</th><th class="text-right">Views</th><th class="text-right">Avg Time</th></tr></thead>
                            <tbody>
                                @forelse($addons['category_interest'] as $ci)
                                    <tr>
                                        <td class="font-weight-bold">{{ $ci['category'] }}</td>
                                        <td class="text-right tabular-nums">{{ $ci['visitors'] }}</td>
                                        <td class="text-right tabular-nums font-weight-bold">{{ $ci['views'] }}</td>
                                        <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($ci['avg_duration']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No category views recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['traffic_sources']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-share-alt text-success"></i> Add-On: Traffic Sources &amp; Referrers</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="traffic_sources">&times; Remove</button>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead><tr><th>Source</th><th class="text-right">Visitors</th><th class="text-right">Views</th><th class="text-right">Share</th></tr></thead>
                            <tbody>
                                @forelse($addons['traffic_sources'] as $src)
                                    <tr>
                                        <td class="font-weight-bold">{{ $src['source'] }}</td>
                                        <td class="text-right tabular-nums">{{ $src['visitors'] }}</td>
                                        <td class="text-right tabular-nums">{{ $src['views'] }}</td>
                                        <td class="text-right tabular-nums font-weight-bold">{{ $src['pct'] }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-4 text-muted">No referrer records yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['hourly_traffic']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-clock text-warning"></i> Add-On: Peak Hours (24h)</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="hourly_traffic">&times; Remove</button>
                    </div>
                    <div class="card-body">
                        @php $maxHr = max(1, (int) collect($addons['hourly_traffic'])->max('views')); @endphp
                        <div class="d-flex align-items-end justify-content-between" style="height: 150px; gap: 3px;">
                            @foreach($addons['hourly_traffic'] as $hr)
                                @php $hPct = (int) round(($hr['views'] / $maxHr) * 100); @endphp
                                <div class="d-flex flex-column align-items-center flex-fill" title="{{ $hr['label'] }}: {{ $hr['views'] }} views ({{ $hr['visitors'] }} visitors)">
                                    <div style="width: 100%; height: 120px; display: flex; align-items: flex-end;">
                                        <div style="width: 100%; height: {{ max(3, $hPct) }}%; background: {{ $hr['views'] > 0 ? '#D97706' : '#E5E7EB' }}; border-radius: 3px 3px 0 0;"></div>
                                    </div>
                                    <span style="font-size: 9px; color: #64748B;">{{ $hr['hour'] % 3 === 0 ? $hr['hour'] : '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['conversion_funnel']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-filter" style="color: #7C3AED;"></i> Add-On: Conversion Funnel</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="conversion_funnel">&times; Remove</button>
                    </div>
                    <div class="card-body">
                        @foreach($addons['conversion_funnel'] as $stage)
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small font-weight-bold mb-1">
                                    <span>{{ $stage['stage'] }}</span>
                                    <span class="tabular-nums">{{ $stage['count'] }} ({{ $stage['pct'] }}%)</span>
                                </div>
                                <div class="progress" style="height: 10px; border-radius: 999px; background: #F3F4F6;">
                                    <div class="progress-bar" style="width: {{ min(100, $stage['pct']) }}%; background: linear-gradient(90deg, #D91E2A, #5B21B6); border-radius: 999px;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['search_queries']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-search text-primary"></i> Add-On: Top &amp; Zero-Result Searches</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="search_queries">&times; Remove</button>
                    </div>
                    <div class="card-body p-0 table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead>
                                <tr>
                                    <th>Search Query</th>
                                    <th class="text-right">Searches</th>
                                    <th class="text-right">Users</th>
                                    <th class="text-right">0-Result</th>
                                    <th class="text-right">Results</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($addons['search_queries'] as $sq)
                                    <tr>
                                        <td class="font-weight-bold text-dark">{{ $sq['query'] }}</td>
                                        <td class="text-right tabular-nums font-weight-bold">{{ $sq['searches_count'] }}</td>
                                        <td class="text-right tabular-nums">{{ $sq['unique_searchers'] }}</td>
                                        <td class="text-right tabular-nums">
                                            @if($sq['zero_result_count'] > 0)
                                                <span class="badge badge-danger">{{ $sq['zero_result_count'] }}</span>
                                            @else
                                                0
                                            @endif
                                        </td>
                                        <td class="text-right tabular-nums">{{ $sq['last_results_count'] !== null ? $sq['last_results_count'] : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No product searches recorded in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['city_breakdown']))
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-city" style="color: #0D9488;"></i> Add-On: City-Level Demand</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="city_breakdown">&times; Remove</button>
                    </div>
                    <div class="card-body p-0 table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 small">
                            <thead>
                                <tr>
                                    <th>City</th>
                                    <th>State</th>
                                    <th class="text-right">Visitors</th>
                                    <th class="text-right">Views</th>
                                    <th class="text-right">Avg Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($addons['city_breakdown'] as $cb)
                                    <tr>
                                        <td class="font-weight-bold text-dark">{{ $cb['city'] }}</td>
                                        <td>{{ $cb['state'] }}</td>
                                        <td class="text-right tabular-nums font-weight-bold">{{ $cb['visitors'] }}</td>
                                        <td class="text-right tabular-nums">{{ $cb['views'] }}</td>
                                        <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($cb['avg_duration']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">No city-level location data recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        @if(isset($addons['new_vs_returning']))
            @php $nvr = $addons['new_vs_returning']; @endphp
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title mb-0"><i class="fas fa-user-friends" style="color: #4F46E5;"></i> Add-On: New vs Returning Visitors</h3>
                        <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="new_vs_returning">&times; Remove</button>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <div class="p-2 rounded border bg-light">
                                    <div class="small text-muted font-weight-bold">NEW VISITORS</div>
                                    <div class="h4 font-weight-bold text-primary mb-0 tabular-nums">{{ $nvr['new_visitors'] }} <small class="text-muted">({{ $nvr['new_pct'] }}%)</small></div>
                                    <div class="small text-muted">{{ $nvr['new_views'] }} views · Avg {{ \App\Services\AnalyticsDashboardService::formatDuration($nvr['new_avg_duration']) }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded border bg-light">
                                    <div class="small text-muted font-weight-bold">RETURNING VISITORS</div>
                                    <div class="h4 font-weight-bold text-danger mb-0 tabular-nums">{{ $nvr['returning_visitors'] }} <small class="text-muted">({{ $nvr['returning_pct'] }}%)</small></div>
                                    <div class="small text-muted">{{ $nvr['returning_views'] }} views · Avg {{ \App\Services\AnalyticsDashboardService::formatDuration($nvr['returning_avg_duration']) }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="progress" style="height: 12px; border-radius: 999px; background: #F1F5F9;">
                            <div class="progress-bar" style="width: {{ min(100, $nvr['new_pct']) }}%; background: #4F46E5;" title="New {{ $nvr['new_pct'] }}%"></div>
                            <div class="progress-bar" style="width: {{ min(100, $nvr['returning_pct']) }}%; background: #D91E2A;" title="Returning {{ $nvr['returning_pct'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if(isset($addons['top_buyers']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-crown text-warning"></i> Add-On: Top Wholesale Buyers &amp; Repeat Customers</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="top_buyers">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Customer &amp; Shop</th>
                            <th>Mobile</th>
                            <th>Location</th>
                            <th class="text-right">Orders</th>
                            <th class="text-right">Total Qty</th>
                            <th class="text-right">Avg Order</th>
                            <th class="text-right">Total Value</th>
                            <th>Last Order</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['top_buyers'] as $buyer)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">
                                        {{ $buyer['customer_name'] }}
                                        @if($buyer['is_repeat'])
                                            <span class="badge badge-soft-success ml-1">Repeat</span>
                                        @endif
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $buyer['shop_name'] }}</div>
                                </td>
                                <td>{{ $buyer['mobile'] }}</td>
                                <td>{{ $buyer['location'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold">{{ $buyer['orders_count'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold text-danger">{{ number_format($buyer['total_quantity']) }} pcs</td>
                                <td class="text-right tabular-nums">₹{{ number_format($buyer['avg_order_value'], 2) }}</td>
                                <td class="text-right tabular-nums font-weight-bold">₹{{ number_format($buyer['total_value'], 2) }}</td>
                                <td class="text-nowrap">{{ $buyer['last_order_at'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No orders placed in this period yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($addons['low_conversion_products']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-exclamation-circle text-danger"></i> Add-On: High-Interest / Low-Conversion Products</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="low_conversion_products">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th class="text-right">Stock</th>
                            <th class="text-right">Views</th>
                            <th class="text-right">Avg Time</th>
                            <th class="text-right">Cart Adds</th>
                            <th class="text-right">Orders</th>
                            <th class="text-right">Conv. Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['low_conversion_products'] as $lcp)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ \Illuminate\Support\Str::limit($lcp['name'], 40) }}</div>
                                    <code class="small">{{ $lcp['sku'] }}</code>
                                </td>
                                <td>{{ $lcp['category'] }}</td>
                                <td class="text-right tabular-nums">
                                    <span class="badge {{ $lcp['stock'] > 0 ? 'badge-light border' : 'badge-danger' }}">{{ $lcp['stock'] }}</span>
                                </td>
                                <td class="text-right tabular-nums font-weight-bold">{{ $lcp['views'] }}</td>
                                <td class="text-right tabular-nums">{{ \App\Services\AnalyticsDashboardService::formatDuration($lcp['avg_duration']) }}</td>
                                <td class="text-right tabular-nums">{{ $lcp['cart_adds'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold text-danger">{{ $lcp['orders_count'] }}</td>
                                <td class="text-right tabular-nums">{{ $lcp['conversion_pct'] }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No product views recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($addons['cart_abandonment']))
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-shopping-cart" style="color: #EA580C;"></i> Add-On: Cart Abandonment &amp; Active Open Carts</h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="cart_abandonment">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Customer &amp; Shop</th>
                            <th>Mobile</th>
                            <th>Location</th>
                            <th class="text-right">Items</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Est. Value</th>
                            <th>Cart Products</th>
                            <th>Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($addons['cart_abandonment'] as $cartRow)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $cartRow['customer_name'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $cartRow['shop_name'] }}</div>
                                </td>
                                <td>{{ $cartRow['mobile'] }}</td>
                                <td>{{ $cartRow['location'] }}</td>
                                <td class="text-right tabular-nums">{{ $cartRow['items_count'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold text-danger">{{ $cartRow['total_quantity'] }} pcs</td>
                                <td class="text-right tabular-nums font-weight-bold">₹{{ number_format($cartRow['estimated_value'], 2) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($cartRow['top_items'], 50) }}</td>
                                <td class="text-nowrap">{{ $cartRow['updated_at'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No active open carts found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(isset($addons['price_access_conversions']))
        @php $pac = $addons['price_access_conversions']; $pacSum = $pac['summary']; @endphp
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">
                    <i class="fas fa-key" style="color: #7C3AED;"></i> Add-On: Price Access Requests vs Orders
                    <span class="badge badge-soft-purple ml-2">{{ $pacSum['requested'] }} Req · {{ $pacSum['approved'] }} Approved · {{ $pacSum['converted'] }} Ordered ({{ $pacSum['conversion_pct'] }}%)</span>
                </h3>
                <button type="button" class="btn btn-xs btn-light border shv-remove-addon" data-addon="price_access_conversions">&times; Remove</button>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-hover mb-0 small">
                    <thead>
                        <tr>
                            <th>Customer &amp; Shop</th>
                            <th>Mobile</th>
                            <th>State</th>
                            <th>Access Status</th>
                            <th>Tier</th>
                            <th>Requested</th>
                            <th class="text-right">Orders</th>
                            <th class="text-right">Order Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pac['rows'] as $pr)
                            <tr>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $pr['name'] }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $pr['shop_name'] }}</div>
                                </td>
                                <td>{{ $pr['mobile'] }}</td>
                                <td>{{ $pr['state'] }}</td>
                                <td><span class="badge {{ $pr['status'] === 'Approved' ? 'badge-soft-success' : 'badge-soft-warning' }}">{{ $pr['status'] }}</span></td>
                                <td><code>{{ $pr['price_tier'] }}</code></td>
                                <td class="text-nowrap">{{ $pr['requested_at'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold">{{ $pr['orders_count'] }}</td>
                                <td class="text-right tabular-nums font-weight-bold">₹{{ number_format($pr['total_value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No price access requests recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- + Add-On Data Modal -->
    <div class="modal fade" id="shvAddOnDataModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title font-weight-bold mb-0"><i class="fas fa-cubes mr-2 text-warning"></i> Add-On Analytics Datasets</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Select additional Power BI panels to display on your dashboard and include in your Excel / CSV / PDF exports.
                    </p>
                    <div class="row">
                        @foreach($addonDefinitions as $aKey => $aMeta)
                            <div class="col-md-6 mb-2">
                                <label class="shv-addon-tile d-flex align-items-start mb-0 h-100" style="gap: 10px;">
                                    <input type="checkbox" class="shv-modal-addon-cb mt-1" value="{{ $aKey }}"
                                        {{ in_array($aKey, $filters['addons'], true) ? 'checked' : '' }}>
                                    <div>
                                        <div class="font-weight-bold small text-dark">
                                            <i class="fas {{ $aMeta['icon'] }} mr-1" style="color: {{ $aMeta['color'] }};"></i>
                                            {{ $aMeta['title'] }}
                                        </div>
                                        <div class="small text-muted" style="line-height: 1.3;">{{ $aMeta['subtitle'] }}</div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <div>
                        <button type="button" class="btn btn-xs btn-outline-dark" id="shvAddonsSelectAll">Select All</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary ml-1" id="shvAddonsClearAll">Clear All</button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-sm btn-light border" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-sm btn-shivam font-weight-bold" id="shvApplyAddonsBtn">
                            <i class="fas fa-check mr-1"></i> Apply Add-On Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('shvAnalyticsFilterForm');
    const rangeInput = document.getElementById('shvRangeInput');
    const stateSelect = document.getElementById('shvStateFilterSelect');
    const startInput = document.getElementById('shvStartDate');
    const endInput = document.getElementById('shvEndDate');

    document.querySelectorAll('.shv-range-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const r = btn.dataset.range || 'weekly';
            if (rangeInput) rangeInput.value = r;
            if (r !== 'custom') {
                form.submit();
            } else {
                document.querySelectorAll('.shv-range-btn').forEach(b => {
                    b.classList.remove('btn-shivam');
                    b.classList.add('btn-light', 'border', 'text-dark');
                });
                btn.classList.remove('btn-light', 'border', 'text-dark');
                btn.classList.add('btn-shivam');
                startInput?.focus();
            }
        });
    });

    [startInput, endInput].forEach(function (el) {
        el?.addEventListener('change', function () {
            if (rangeInput) rangeInput.value = 'custom';
        });
    });

    function filterByState(stateName) {
        if (!stateSelect) return;
        stateSelect.value = stateName || '';
        form.submit();
    }

    document.getElementById('shvClearMapState')?.addEventListener('click', function () {
        filterByState('');
    });

    document.querySelectorAll('.shv-state-table-row').forEach(function (row) {
        row.addEventListener('click', function () {
            const clickedState = row.dataset.state || '';
            const current = stateSelect?.value || '';
            filterByState(current === clickedState ? '' : clickedState);
        });
    });

    // India Map Hover Tooltip + Click-to-Filter State
    const mapWrap = document.getElementById('shvIndiaMapWrap');
    const mapTooltip = document.getElementById('shvMapTooltip');

    function showMapTooltip(evt, html) {
        if (!mapWrap || !mapTooltip) return;
        const rect = mapWrap.getBoundingClientRect();
        const left = Math.min(rect.width - 155, Math.max(8, evt.clientX - rect.left + 12));
        const top = Math.min(rect.height - 70, Math.max(8, evt.clientY - rect.top - 12));
        mapTooltip.innerHTML = html;
        mapTooltip.style.left = left + 'px';
        mapTooltip.style.top = top + 'px';
        mapTooltip.classList.remove('d-none');
    }

    function hideMapTooltip() {
        mapTooltip?.classList.add('d-none');
    }

    document.querySelectorAll('.shv-india-state').forEach(function (pathEl) {
        pathEl.addEventListener('mousemove', function (e) {
            const st = pathEl.dataset.state || '';
            const vis = pathEl.dataset.visitors || '0';
            const views = pathEl.dataset.views || '0';
            const avg = pathEl.dataset.avg || '0s';
            showMapTooltip(e, '<strong>' + st + '</strong><br>Visitors: ' + vis + ' · Views: ' + views + '<br>Avg Time: ' + avg);
        });
        pathEl.addEventListener('mouseleave', hideMapTooltip);
        pathEl.addEventListener('click', function () {
            const st = pathEl.dataset.state || '';
            const current = stateSelect?.value || '';
            filterByState(current === st ? '' : st);
        });
    });

    document.querySelectorAll('.shv-map-point').forEach(function (dot) {
        dot.addEventListener('mousemove', function (e) {
            e.stopPropagation();
            const city = dot.dataset.city || '';
            const st = dot.dataset.state || '';
            const vis = dot.dataset.visitors || '0';
            const views = dot.dataset.views || '0';
            const avg = dot.dataset.avg || '0s';
            const title = city && city !== st ? (city + ', ' + st) : st;
            showMapTooltip(e, '<strong>' + title + '</strong><br>Visitors: ' + vis + ' · Views: ' + views + '<br>Avg Time: ' + avg);
        });
        dot.addEventListener('mouseleave', hideMapTooltip);
        dot.addEventListener('click', function (e) {
            e.stopPropagation();
            filterByState(dot.dataset.state || '');
        });
    });

    // Trend Chart Hover Tooltip
    const trendTooltip = document.getElementById('shvTrendTooltip');
    const trendCardBody = document.getElementById('shvTrendSvg')?.parentElement;
    document.querySelectorAll('.shv-trend-bar').forEach(function (bar) {
        bar.addEventListener('mousemove', function (e) {
            if (!trendTooltip || !trendCardBody) return;
            const rect = trendCardBody.getBoundingClientRect();
            trendTooltip.innerHTML = '<strong>' + bar.dataset.label + '</strong><br>Visitors: ' + bar.dataset.visitors + ' · Views: ' + bar.dataset.views + '<br>Avg Time: ' + bar.dataset.avg;
            trendTooltip.style.left = Math.min(rect.width - 150, Math.max(8, e.clientX - rect.left + 10)) + 'px';
            trendTooltip.style.top = Math.max(8, e.clientY - rect.top - 40) + 'px';
            trendTooltip.classList.remove('d-none');
        });
        bar.addEventListener('mouseleave', function () {
            trendTooltip?.classList.add('d-none');
        });
    });

    // Add-On Data Modal Apply & Remove Handlers
    function submitWithAddons(addonKeys) {
        form.querySelectorAll('.shv-active-addon-input').forEach(el => el.remove());
        addonKeys.forEach(function (key) {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'addons[]';
            inp.value = key;
            inp.className = 'shv-active-addon-input';
            form.appendChild(inp);
        });
        form.submit();
    }

    document.getElementById('shvAddonsSelectAll')?.addEventListener('click', function () {
        document.querySelectorAll('.shv-modal-addon-cb').forEach(cb => cb.checked = true);
    });
    document.getElementById('shvAddonsClearAll')?.addEventListener('click', function () {
        document.querySelectorAll('.shv-modal-addon-cb').forEach(cb => cb.checked = false);
    });
    document.getElementById('shvApplyAddonsBtn')?.addEventListener('click', function () {
        const selected = Array.from(document.querySelectorAll('.shv-modal-addon-cb:checked')).map(cb => cb.value);
        submitWithAddons(selected);
    });
    document.querySelectorAll('.shv-remove-addon').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const removeKey = btn.dataset.addon;
            const remaining = Array.from(form.querySelectorAll('.shv-active-addon-input'))
                .map(el => el.value)
                .filter(v => v !== removeKey);
            submitWithAddons(remaining);
        });
    });

    // Sync Live Now KPI card with navbar live visitor poll
    const navLive = document.getElementById('shvLiveVisitorsCount');
    const kpiLive = document.getElementById('shvAnalyticsLiveNow');
    if (navLive && kpiLive && typeof MutationObserver !== 'undefined') {
        new MutationObserver(function () {
            kpiLive.textContent = navLive.textContent;
        }).observe(navLive, { childList: true, characterData: true, subtree: true });
    }
});
</script>
@endpush
