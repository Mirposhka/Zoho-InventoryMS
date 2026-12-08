@extends('layouts.master')

@section('title', 'Outgoing Products | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Outgoing Products</h1>
                <p class="ims-page-subtitle">Record customer dispatches with pricing snapshots and invoices. <span class="ims-kbd-hint"><kbd>/</kbd> search &middot; <kbd>n</kbd> new</span></p>
            </div>
            <div class="ims-actions">
                <a id="export-out-pdf" href="{{ route('exportPDF.outgoingAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a id="export-out-excel" href="{{ route('exportExcel.outgoingAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Record Outgoing</button>
            </div>
        </div>

        <div class="ims-filter-bar">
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
                <table id="outgoing-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 56px;">ID</th>
                        <th>Reference</th>
                        <th>Product</th>
                        <th>Customer</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th style="width: 215px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('outgoing.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        var basePdfUrl = "{{ route('exportPDF.outgoingAll') }}";
        var baseExcelUrl = "{{ route('exportExcel.outgoingAll') }}";

        function syncExportLinks() {
            var params = $.param({
                date_from: $('#filter-date-from').val() || undefined,
                date_to: $('#filter-date-to').val() || undefined
            });
            var suffix = params ? ('?' + params) : '';
            $('#export-out-pdf').attr('href', basePdfUrl + suffix);
            $('#export-out-excel').attr('href', baseExcelUrl + suffix);
        }

        function updateLineTotal() {
            var qty = parseInt($('#qty').val(), 10) || 0;
            var price = parseInt($('#unit_price').val(), 10) || 0;
            $('#line-total-display').text((qty * price).toLocaleString());
        }

        function syncStockOptions(updatedStocks) {
            if (!updatedStocks) {
                return;
            }
            Object.keys(updatedStocks).forEach(function (productId) {
                var info = updatedStocks[productId];
                var $opt = $('#product_id option[value="' + productId + '"]');
                if ($opt.length && info) {
                    var skuPart = $opt.data('sku') ? (' [' + $opt.data('sku') + ']') : '';
                    $opt.text(info.name + skuPart + ' (In stock: ' + info.qty + ' ' + (info.unit || 'pcs') + ')');
                }
            });
        }

        var outgoingTable = initCrudPage({
            tableSelector: '#outgoing-table',
            ajaxUrl: "{{ route('api.outgoing') }}",
            ajaxData: function (d) {
                d.date_from = $('#filter-date-from').val();
                d.date_to = $('#filter-date-to').val();
            },
            resourceUrl: "{{ url('outgoing') }}",
            addTitle: 'Record Outgoing Product',
            editTitle: 'Edit Outgoing Product',
            deleteWarning: 'Deleting this record will restore the dispatched quantity back to product stock.',
            emptyMessage: 'No outgoing shipments match the current filters.',
            fields: ['reference_no', 'product_id', 'customer_id', 'qty', 'unit_price', 'date', 'notes'],
            onAdd: function ($form) {
                $form.find('#date').val(new Date().toISOString().slice(0, 10));
                $form.find('#unit_price').val('');
                updateLineTotal();
            },
            onEdit: function () {
                updateLineTotal();
            },
            onSuccess: function (data) {
                if (data && data.updated_stocks) {
                    syncStockOptions(data.updated_stocks);
                }
            },
            columns: [
                {data: 'id', name: 'outgoing_products.id'},
                {data: 'reference_no', name: 'outgoing_products.reference_no', className: 'ims-num'},
                {data: 'product_name', name: 'product.name'},
                {data: 'customer_name', name: 'customer.name'},
                {data: 'qty', name: 'outgoing_products.qty', className: 'ims-num'},
                {data: 'unit_price', name: 'outgoing_products.unit_price', className: 'ims-num'},
                {data: 'total_price', name: 'outgoing_products.total_price', className: 'ims-num'},
                {data: 'date', name: 'outgoing_products.date', className: 'ims-num'},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ]
        });

        $('#product_id').on('change', function () {
            var defaultPrice = $(this).find('option:selected').data('price');
            if (defaultPrice !== undefined && defaultPrice !== '') {
                $('#unit_price').val(defaultPrice);
            }
            updateLineTotal();
        });

        $('#qty, #unit_price').on('input change', updateLineTotal);

        $('#filter-date-from, #filter-date-to').on('change', function () {
            syncExportLinks();
            outgoingTable.ajax.reload();
        });

        $('#filter-reset').on('click', function () {
            $('#filter-date-from').val('');
            $('#filter-date-to').val('');
            syncExportLinks();
            outgoingTable.ajax.reload();
        });
    </script>
@endsection
