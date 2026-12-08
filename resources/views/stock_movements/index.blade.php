@extends('layouts.master')

@section('title', 'Stock Ledger | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Stock Ledger & Adjustments</h1>
                <p class="ims-page-subtitle">Immutable audit trail of every stock change across purchases, dispatches, and manual counts.</p>
            </div>
            <div class="ims-actions">
                <a id="export-ledger-pdf" href="{{ route('exportPDF.stockMovementsAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a id="export-ledger-excel" href="{{ route('exportExcel.stockMovementsAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal-adjust"><i class="fa fa-sliders"></i> Adjust Stock</button>
            </div>
        </div>

        <div class="ims-filter-bar">
            <div class="ims-filter-group">
                <label for="filter-product">Product</label>
                <select id="filter-product" class="form-control">
                    <option value="">All products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ (string) $selectedProductId === (string) $p->id ? 'selected' : '' }}>
                            {{ $p->name }}{{ $p->sku ? ' ('.$p->sku.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="ims-filter-group">
                <label for="filter-type">Movement Type</label>
                <select id="filter-type" class="form-control">
                    <option value="">All types</option>
                    <option value="purchase">Purchase</option>
                    <option value="outgoing">Outgoing</option>
                    <option value="adjustment">Adjustment</option>
                    <option value="reversal">Reversal</option>
                </select>
            </div>

            <div class="ims-filter-group">
                <label for="filter-date-from">From Date</label>
                <input type="date" id="filter-date-from" class="form-control">
            </div>

            <div class="ims-filter-group">
                <label for="filter-date-to">To Date</label>
                <input type="date" id="filter-date-to" class="form-control">
            </div>

            <div>
                <button type="button" id="filter-reset" class="btn btn-default" style="height: 32px; padding: 4px 12px;">Reset</button>
            </div>
        </div>

        <div class="box-body">
            <div class="table-responsive">
                <table id="ledger-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 56px;">ID</th>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Change</th>
                        <th>Before &rarr; After</th>
                        <th>Reason</th>
                        <th>User</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-adjust" tabindex="-1" role="dialog" aria-labelledby="modal-adjust-title" aria-hidden="true" data-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="form-ledger-adjust" method="post" action="{{ route('stockMovements.adjust') }}">
                    @csrf
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h3 class="modal-title" id="modal-adjust-title">Manual Stock Adjustment</h3>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger ims-form-alert hidden" role="alert"></div>

                        <div class="form-group">
                            <label for="adjust-product">Product</label>
                            <select id="adjust-product" name="product_id" class="form-control" required>
                                <option value="">Select product...</option>
                                @foreach($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (Current: {{ $p->qty }} {{ $p->unit ?: 'pcs' }})</option>
                                @endforeach
                            </select>
                            <span class="help-block with-errors"></span>
                        </div>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="adjust-mode">Adjustment Type</label>
                                    <select id="adjust-mode" name="mode" class="form-control" required>
                                        <option value="add">Add stock (+)</option>
                                        <option value="subtract">Remove stock (-)</option>
                                        <option value="set">Set exact physical count (=)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="adjust-qty">Quantity</label>
                                    <input type="number" id="adjust-qty" name="qty" class="form-control" min="0" step="1" required>
                                    <span class="help-block with-errors"></span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="adjust-reason">Reason</label>
                            <input type="text" id="adjust-reason" name="reason" class="form-control" maxlength="255" placeholder="e.g. Damaged units, cycle count, shrinkage, customer return" required>
                            <span class="help-block with-errors"></span>
                        </div>

                        <div class="form-group">
                            <label for="adjust-date">Date</label>
                            <input type="date" id="adjust-date" name="occurred_at" class="form-control" value="{{ date('Y-m-d') }}" required>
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
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        var basePdfUrl = "{{ route('exportPDF.stockMovementsAll') }}";
        var baseExcelUrl = "{{ route('exportExcel.stockMovementsAll') }}";

        function syncExportLinks() {
            var params = $.param({
                product_id: $('#filter-product').val() || undefined,
                type: $('#filter-type').val() || undefined,
                date_from: $('#filter-date-from').val() || undefined,
                date_to: $('#filter-date-to').val() || undefined
            });
            var suffix = params ? ('?' + params) : '';
            $('#export-ledger-pdf').attr('href', basePdfUrl + suffix);
            $('#export-ledger-excel').attr('href', baseExcelUrl + suffix);
        }

        var ledgerTable = $('#ledger-table').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            order: [[0, 'desc']],
            ajax: {
                url: "{{ route('api.stockMovements') }}",
                data: function (d) {
                    d.product_id = $('#filter-product').val();
                    d.type = $('#filter-type').val();
                    d.date_from = $('#filter-date-from').val();
                    d.date_to = $('#filter-date-to').val();
                }
            },
            columns: [
                {data: 'id', name: 'stock_movements.id'},
                {data: 'occurred_at', name: 'stock_movements.occurred_at', className: 'ims-num'},
                {data: 'product_name', name: 'product.name'},
                {data: 'type', name: 'stock_movements.type'},
                {data: 'qty_change', name: 'stock_movements.qty_change'},
                {data: 'balance', name: 'balance', orderable: false, searchable: false, className: 'ims-num'},
                {data: 'reason', name: 'stock_movements.reason'},
                {data: 'user_name', name: 'user.name'}
            ],
            language: {
                processing: 'Loading movements...',
                emptyTable: 'No stock movements recorded yet.',
                zeroRecords: 'No matching movements found.',
                search: '',
                searchPlaceholder: 'Search...'
            }
        });

        syncExportLinks();

        $('#filter-product, #filter-type, #filter-date-from, #filter-date-to').on('change', function () {
            syncExportLinks();
            ledgerTable.ajax.reload();
        });

        $('#filter-reset').on('click', function () {
            $('#filter-product').val('');
            $('#filter-type').val('');
            $('#filter-date-from').val('');
            $('#filter-date-to').val('');
            syncExportLinks();
            ledgerTable.ajax.reload();
        });

        $('#modal-adjust').on('show.bs.modal', function () {
            $('#form-ledger-adjust')[0].reset();
            $('#adjust-date').val(new Date().toISOString().slice(0, 10));
            $('#form-ledger-adjust .ims-form-alert').addClass('hidden').text('');
        });

        $('#form-ledger-adjust').on('submit', function (e) {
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
                    ledgerTable.ajax.reload(null, false);
                    window.imsToast((data && data.message) || 'Stock adjusted.', 'success');
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Unable to apply adjustment.';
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

        // Auto-open adjustment modal if ?adjust=1
        if (new URLSearchParams(window.location.search).get('adjust') === '1') {
            $('#modal-adjust').modal('show');
        }
    </script>
@endsection
