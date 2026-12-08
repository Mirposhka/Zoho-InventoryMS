@extends('layouts.master')

@section('title', $product->name.' | Stock Card')

@section('content')
    <div style="margin-bottom: 14px;">
        <a href="{{ route('products.index') }}" style="color: var(--ims-text-subtle); font-size: 13px;">
            <i class="fa fa-arrow-left"></i> Back to Products
        </a>
    </div>

    <div class="box">
        <div class="ims-page-header">
            <div style="display: flex; align-items: center; gap: 14px;">
                @if($product->image)
                    <img src="{{ url($product->image) }}" alt="{{ $product->name }}" class="ims-thumb" width="56" height="56">
                @endif
                <div>
                    <h1 class="ims-page-title">
                        {{ $product->name }}
                        @if($product->sku)
                            <span class="ims-badge ims-badge-neutral" style="margin-left: 6px; vertical-align: middle;">{{ $product->sku }}</span>
                        @endif
                    </h1>
                    <p class="ims-page-subtitle">
                        Category: {{ $product->category?->name ?? 'Uncategorized' }}
                        &middot; Unit: {{ $product->unit ?: 'pcs' }}
                    </p>
                </div>
            </div>
            <div class="ims-actions">
                <a href="{{ route('purchases.index', ['restock' => $product->id]) }}" class="btn btn-default">
                    <i class="fa fa-arrow-down"></i> Restock Purchase
                </a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal-adjust">
                    <i class="fa fa-sliders"></i> Adjust Stock
                </button>
            </div>
        </div>
    </div>

    <div class="ims-kpi-grid">
        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Current Stock <i class="fa fa-cubes"></i></span>
            <span class="ims-kpi-value" id="card-current-qty">{{ number_format($product->qty) }} <small style="font-size: 14px; font-weight: 500; color: var(--ims-text-subtle);">{{ $product->unit ?: 'pcs' }}</small></span>
            <span class="ims-kpi-meta">
                @php($status = $product->stockStatus())
                <span class="ims-badge {{ $status === 'out' ? 'ims-badge-danger' : ($status === 'low' ? 'ims-badge-warning' : 'ims-badge-success') }}">
                    {{ $status === 'out' ? 'Out of stock' : ($status === 'low' ? 'Low stock' : 'Healthy stock') }}
                </span>
            </span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Reorder Level <i class="fa fa-bell-o"></i></span>
            <span class="ims-kpi-value">{{ number_format($product->reorder_level ?? 5) }}</span>
            <span class="ims-kpi-meta">Alert triggers at or below this level</span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Stock Valuation <i class="fa fa-line-chart"></i></span>
            <span class="ims-kpi-value">{{ number_format((int) $product->price * (int) $product->qty) }}</span>
            <span class="ims-kpi-meta">Unit price: {{ number_format((int) $product->price) }}</span>
        </div>

        <div class="ims-kpi-card">
            <span class="ims-kpi-label">Lifetime Flow <i class="fa fa-exchange"></i></span>
            <span class="ims-kpi-value">+{{ number_format($totalPurchased) }} / -{{ number_format($totalOutgoing) }}</span>
            <span class="ims-kpi-meta">Purchased vs. dispatched units</span>
        </div>
    </div>

    <div class="box">
        <div class="ims-page-header">
            <div>
                <h2 class="ims-page-title" style="font-size: 15px;">Stock Movement History</h2>
                <p class="ims-page-subtitle">Immutable audit trail of purchases, dispatches, and manual adjustments.</p>
            </div>
            <a href="{{ route('stockMovements.index', ['product_id' => $product->id]) }}" class="btn btn-default btn-xs">Open in Ledger</a>
        </div>
        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th class="text-right">Change</th>
                        <th class="text-right">Before &rarr; After</th>
                        <th>Reason / Reference</th>
                        <th>User</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($product->stockMovements as $m)
                        <tr>
                            <td class="ims-num">{{ $m->occurred_at }}</td>
                            <td>
                                <span class="ims-badge {{ $m->type === 'purchase' ? 'ims-badge-success' : ($m->type === 'outgoing' ? 'ims-badge-warning' : 'ims-badge-accent') }}">
                                    {{ ucfirst($m->type) }}
                                </span>
                            </td>
                            <td class="text-right ims-num" style="font-weight: 600; color: {{ $m->qty_change >= 0 ? 'var(--ims-success)' : 'var(--ims-danger)' }};">
                                {{ $m->qty_change >= 0 ? '+'.$m->qty_change : $m->qty_change }}
                            </td>
                            <td class="text-right ims-num">{{ $m->qty_before }} &rarr; {{ $m->qty_after }}</td>
                            <td>{{ $m->reason ?: '-' }}</td>
                            <td>{{ $m->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="color: var(--ims-text-subtle); padding: 28px;">
                                No stock movements logged for this product yet.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-adjust" tabindex="-1" role="dialog" aria-labelledby="modal-adjust-title" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="form-card-adjust" method="post" action="{{ route('stockMovements.adjust') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h3 class="modal-title" id="modal-adjust-title">Adjust Stock: {{ $product->name }}</h3>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger ims-form-alert hidden" role="alert"></div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="card-adjust-mode">Adjustment Type</label>
                                    <select id="card-adjust-mode" name="mode" class="form-control" required>
                                        <option value="add">Add stock (+)</option>
                                        <option value="subtract">Remove stock (-)</option>
                                        <option value="set">Set exact physical count (=)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="card-adjust-qty">Quantity</label>
                                    <input type="number" id="card-adjust-qty" name="qty" class="form-control" min="0" step="1" required>
                                    <span class="help-block with-errors"></span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="card-adjust-reason">Reason</label>
                            <input type="text" id="card-adjust-reason" name="reason" class="form-control" maxlength="255" placeholder="e.g. Damaged units, cycle count, customer return" required>
                            <span class="help-block with-errors"></span>
                        </div>

                        <div class="form-group">
                            <label for="card-adjust-date">Date</label>
                            <input type="date" id="card-adjust-date" name="occurred_at" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Apply Adjustment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('bot')
    <script>
        $('#form-card-adjust').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type="submit"]');
            var label = $btn.text();
            $btn.prop('disabled', true).text('Applying...');
            $form.find('.ims-form-alert').addClass('hidden').text('');

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                success: function (data) {
                    $('#modal-adjust').modal('hide');
                    window.imsToast((data && data.message) || 'Stock adjusted.', 'success');
                    setTimeout(function () { window.location.reload(); }, 500);
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Unable to adjust stock.';
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var k = Object.keys(xhr.responseJSON.errors)[0];
                        if (k) msg = xhr.responseJSON.errors[k][0];
                    }
                    $form.find('.ims-form-alert').removeClass('hidden').text(msg);
                },
                complete: function () {
                    $btn.prop('disabled', false).text(label);
                }
            });
        });
    </script>
@endsection
