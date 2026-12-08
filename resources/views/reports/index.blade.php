@extends('layouts.master')

@section('title', 'Reports | Inventory MS')

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Inventory &amp; Movement Reports</h1>
                <p class="ims-page-subtitle">Financial valuation, top-moving items, and slow/dead stock analysis.</p>
            </div>
            <div class="ims-actions">
                <a href="{{ route('reports.pdf', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'category_id' => $categoryId]) }}" class="btn btn-primary">
                    <i class="fa fa-file-pdf-o"></i> Export PDF Report
                </a>
            </div>
        </div>

        <form method="get" action="{{ route('reports.index') }}" class="ims-filter-bar">
            <div class="ims-filter-group">
                <label for="report-from">From Date</label>
                <input type="date" id="report-from" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>
            <div class="ims-filter-group">
                <label for="report-to">To Date</label>
                <input type="date" id="report-to" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
            <div class="ims-filter-group">
                <label for="report-category">Category</label>
                <select id="report-category" name="category_id" class="form-control">
                    <option value="">All categories</option>
                    @foreach($categories as $id => $name)
                        <option value="{{ $id }}" {{ (string) $categoryId === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary" style="height: 32px; padding: 4px 14px;">Apply</button>
                <a href="{{ route('reports.index') }}" class="btn btn-default" style="height: 32px; padding: 4px 12px;">Reset</a>
            </div>
        </form>
    </div>

    <div class="ims-kpi-grid">
        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Current Inventory Value <i class="fa fa-cubes"></i></span>
            <span class="ims-kpi-value">{{ number_format($summary['inventory_value']) }}</span>
            <span class="ims-kpi-meta">{{ number_format($summary['total_units']) }} units on hand</span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Purchase Spend <i class="fa fa-arrow-down"></i></span>
            <span class="ims-kpi-value">{{ number_format($summary['purchase_spend']) }}</span>
            <span class="ims-kpi-meta">+{{ number_format($summary['units_purchased']) }} units received</span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Outgoing Value <i class="fa fa-arrow-up"></i></span>
            <span class="ims-kpi-value">{{ number_format($summary['outgoing_value']) }}</span>
            <span class="ims-kpi-meta">-{{ number_format($summary['units_dispatched']) }} units dispatched</span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Period Net Flow <i class="fa fa-exchange"></i></span>
            @php($net = $summary['outgoing_value'] - $summary['purchase_spend'])
            <span class="ims-kpi-value">{{ $net >= 0 ? '+'.number_format($net) : number_format($net) }}</span>
            <span class="ims-kpi-meta">Outgoing value minus purchase spend</span>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="box">
                <div class="ims-page-header">
                    <div>
                        <h2 class="ims-page-title" style="font-size: 15px;">Top-Moving Products</h2>
                        <p class="ims-page-subtitle">Highest dispatched volume ({{ $dateFrom }} to {{ $dateTo }})</p>
                    </div>
                </div>
                <div class="box-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">Dispatched</th>
                                <th class="text-right">Value</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($topMoving as $row)
                                <tr>
                                    <td>
                                        @if($row->product)
                                            <a href="{{ route('products.show', $row->product->id) }}" class="ims-product-link">{{ $row->product->name }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-right ims-num">{{ number_format((int) $row->dispatched_qty) }}</td>
                                    <td class="text-right ims-num">{{ number_format((int) $row->dispatched_value) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                        No outgoing movement in this date range.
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
                        <h2 class="ims-page-title" style="font-size: 15px;">Dead / Slow Stock</h2>
                        <p class="ims-page-subtitle">In-stock products with zero outgoing movement in range</p>
                    </div>
                </div>
                <div class="box-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">On Hand</th>
                                <th class="text-right">Tied-Up Value</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($deadStock as $item)
                                <tr>
                                    <td><a href="{{ route('products.show', $item->id) }}" class="ims-product-link">{{ $item->name }}</a></td>
                                    <td class="text-right ims-num">{{ $item->qty }} {{ $item->unit ?: 'pcs' }}</td>
                                    <td class="text-right ims-num">{{ number_format((int) $item->price * (int) $item->qty) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                        No stagnant stock in this period.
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
                <h2 class="ims-page-title" style="font-size: 15px;">Valuation Breakdown by Category</h2>
                <p class="ims-page-subtitle">Current stock count and capital distribution</p>
            </div>
        </div>
        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-right">SKUs</th>
                        <th class="text-right">Total Units</th>
                        <th class="text-right">Inventory Value</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($categoryBreakdown as $row)
                        <tr>
                            <td>{{ $row->category_name }}</td>
                            <td class="text-right ims-num">{{ number_format((int) $row->sku_count) }}</td>
                            <td class="text-right ims-num">{{ number_format((int) $row->total_qty) }}</td>
                            <td class="text-right ims-num">{{ number_format((int) $row->total_value) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center" style="color: var(--ims-text-subtle); padding: 24px;">
                                No inventory data yet.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
