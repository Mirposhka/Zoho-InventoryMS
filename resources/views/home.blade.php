@extends('layouts.master')

@section('title', 'Dashboard | Inventory MS')

@section('content')
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px;">
        <div>
            <h1 class="ims-page-title">Dashboard</h1>
            <p class="ims-page-subtitle">Inventory valuation, stock health, and 14-day movement trends.</p>
        </div>
        <div class="ims-actions">
            <a href="{{ route('stockMovements.index', ['adjust' => 1]) }}" class="btn btn-default"><i class="fa fa-sliders"></i> Adjust Stock</a>
            <a href="{{ route('reports.index') }}" class="btn btn-primary"><i class="fa fa-bar-chart"></i> Full Reports</a>
        </div>
    </div>

    <div class="ims-kpi-grid">
        <a href="{{ route('products.index') }}" class="ims-kpi-card">
            <span class="ims-kpi-label">Inventory Value <i class="fa fa-line-chart"></i></span>
            <span class="ims-kpi-value">{{ number_format($stats['inventory_value']) }}</span>
            <span class="ims-kpi-meta">{{ number_format($stats['products']) }} SKUs &middot; {{ number_format($stats['total_units']) }} units</span>
        </a>

        <a href="{{ route('products.index') }}" class="ims-kpi-card">
            <span class="ims-kpi-label">Reorder Attention <i class="fa fa-exclamation-triangle"></i></span>
            <span class="ims-kpi-value">{{ number_format($stats['out_of_stock_count'] + $stats['low_stock_count']) }}</span>
            <span class="ims-kpi-meta">{{ number_format($stats['out_of_stock_count']) }} out &middot; {{ number_format($stats['low_stock_count']) }} at/below reorder point</span>
        </a>

        <a href="{{ route('purchases.index') }}" class="ims-kpi-card">
            <span class="ims-kpi-label">Purchases (30d) <i class="fa fa-arrow-down"></i></span>
            <span class="ims-kpi-value">+{{ number_format($stats['units_in_30d']) }}</span>
            <span class="ims-kpi-meta">Spend: {{ number_format($stats['spend_30d']) }} &middot; {{ number_format($stats['suppliers']) }} suppliers</span>
        </a>

        <a href="{{ route('outgoing.index') }}" class="ims-kpi-card">
            <span class="ims-kpi-label">Outgoing (30d) <i class="fa fa-arrow-up"></i></span>
            <span class="ims-kpi-value">-{{ number_format($stats['units_out_30d']) }}</span>
            <span class="ims-kpi-meta">Value: {{ number_format($stats['revenue_30d']) }} &middot; {{ number_format($stats['customers']) }} customers</span>
        </a>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="box">
                <div class="ims-page-header">
                    <div>
                        <h2 class="ims-page-title" style="font-size: 15px;">14-Day Stock Flow</h2>
                        <p class="ims-page-subtitle">Daily purchased vs. dispatched units</p>
                    </div>
                    <div class="ims-chart-legend">
                        <span><i class="ims-dot" style="background: #0f766e;"></i> Purchased</span>
                        <span><i class="ims-dot" style="background: #94a3b8;"></i> Outgoing</span>
                    </div>
                </div>
                <div class="box-body">
                    <svg viewBox="0 0 560 175" width="100%" height="175" role="img" aria-label="14-day stock movement chart" style="display: block;">
                        <line x1="28" y1="140" x2="552" y2="140" stroke="#e2e8f0" stroke-width="1" />
                        <line x1="28" y1="80" x2="552" y2="80" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="28" y1="20" x2="552" y2="20" stroke="#f1f5f9" stroke-width="1" />
                        <text x="22" y="24" text-anchor="end" font-size="10" fill="#64748b">{{ $maxDailyUnits }}</text>
                        <text x="22" y="143" text-anchor="end" font-size="10" fill="#64748b">0</text>
                        @foreach($dailyFlow as $idx => $pt)
                            @php
                                $slotX = 36 + ($idx * 37);
                                $inH = (int) round(($pt['in'] / $maxDailyUnits) * 118);
                                $outH = (int) round(($pt['out'] / $maxDailyUnits) * 118);
                            @endphp
                            <g>
                                <rect x="{{ $slotX }}" y="{{ 140 - $inH }}" width="11" height="{{ max($inH, $pt['in'] > 0 ? 2 : 0) }}" rx="2" fill="#0f766e">
                                    <title>{{ $pt['label'] }}: +{{ $pt['in'] }} purchased</title>
                                </rect>
                                <rect x="{{ $slotX + 13 }}" y="{{ 140 - $outH }}" width="11" height="{{ max($outH, $pt['out'] > 0 ? 2 : 0) }}" rx="2" fill="#94a3b8">
                                    <title>{{ $pt['label'] }}: -{{ $pt['out'] }} outgoing</title>
                                </rect>
                                @if($idx % 2 === 0 || $idx === 13)
                                    <text x="{{ $slotX + 12 }}" y="158" text-anchor="middle" font-size="10" fill="#64748b">{{ $pt['label'] }}</text>
                                @endif
                            </g>
                        @endforeach
                    </svg>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="box">
                <div class="ims-page-header">
                    <div>
                        <h2 class="ims-page-title" style="font-size: 15px;">Valuation by Category</h2>
                        <p class="ims-page-subtitle">Top categories by on-hand stock value</p>
                    </div>
                </div>
                <div class="box-body">
                    @php($maxCatVal = max(1, (int) $categoryValuation->max('total_value')))
                    @forelse($categoryValuation as $cat)
                        @php($pct = round(((int) $cat->total_value / $maxCatVal) * 100))
                        <div class="ims-bar-row">
                            <div class="ims-bar-meta">
                                <span><strong>{{ $cat->name }}</strong> <small style="color: var(--ims-text-subtle);">({{ $cat->sku_count }} SKUs)</small></span>
                                <span class="ims-num">{{ number_format((int) $cat->total_value) }}</span>
                            </div>
                            <div class="ims-bar-track">
                                <div class="ims-bar-fill" style="width: {{ max($pct, 2) }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <p style="color: var(--ims-text-subtle); margin: 0; text-align: center; padding: 36px 0;">
                            Add products to see category valuation.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="box">
                <div class="ims-page-header">
                    <div>
                        <h2 class="ims-page-title" style="font-size: 15px;">Reorder Queue</h2>
                        <p class="ims-page-subtitle">Products at or below their reorder level</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="btn btn-default btn-xs">View all</a>
                </div>
                <div class="box-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">Stock / Reorder</th>
                                <th class="text-right">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($lowStockProducts as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('products.show', $item->id) }}" class="ims-product-link">{{ $item->name }}</a>
                                        @if($item->sku)
                                            <div style="font-size: 11.5px; color: var(--ims-text-subtle);">{{ $item->sku }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right ims-num">
                                        <span class="ims-badge {{ $item->qty <= 0 ? 'ims-badge-danger' : 'ims-badge-warning' }}">
                                            {{ $item->qty }} / {{ $item->reorder_level ?? 5 }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('purchases.index', ['restock' => $item->id]) }}" class="btn btn-default btn-xs">
                                            <i class="fa fa-plus"></i> Restock
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                        All products are above their reorder points.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="box">
                <div class="ims-page-header">
                    <div>
                        <h2 class="ims-page-title" style="font-size: 15px;">Recent Outgoing</h2>
                        <p class="ims-page-subtitle">Latest dispatched orders</p>
                    </div>
                    <a href="{{ route('outgoing.index') }}" class="btn btn-default btn-xs">View all</a>
                </div>
                <div class="box-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th>Customer</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Total</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($recentOutgoing as $row)
                                <tr>
                                    <td>{{ $row->product?->name ?? '-' }}</td>
                                    <td>{{ $row->customer?->name ?? '-' }}</td>
                                    <td class="text-right ims-num">-{{ $row->qty }}</td>
                                    <td class="text-right ims-num">{{ number_format((int) $row->total_price) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                        No outgoing shipments recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="box">
        <div class="ims-page-header">
            <div>
                <h2 class="ims-page-title" style="font-size: 15px;">Recent Purchases</h2>
                <p class="ims-page-subtitle">Latest incoming stock receipts</p>
            </div>
            <a href="{{ route('purchases.index') }}" class="btn btn-default btn-xs">View all</a>
        </div>
        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Total</th>
                        <th>Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentPurchases as $row)
                        <tr>
                            <td class="ims-num">{{ $row->reference_no ?: 'PO-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $row->product?->name ?? '-' }}</td>
                            <td>{{ $row->supplier?->name ?? '-' }}</td>
                            <td class="text-right ims-num"><span class="ims-badge ims-badge-success">+{{ $row->qty }}</span></td>
                            <td class="text-right ims-num">{{ number_format((int) $row->total_price) }}</td>
                            <td class="ims-num">{{ $row->date }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                No purchases recorded yet.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
