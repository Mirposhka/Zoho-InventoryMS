@extends('layouts.master')

@section('title', 'Purchases | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Purchases</h1>
                <p class="ims-page-subtitle">Record incoming supplier deliveries with unit cost snapshots and invoices. <span class="ims-kbd-hint"><kbd>/</kbd> search &middot; <kbd>n</kbd> new</span></p>
            </div>
            <div class="ims-actions">
                <a id="export-in-pdf" href="{{ route('exportPDF.purchasesAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a id="export-in-excel" href="{{ route('exportExcel.purchasesAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Record Purchase</button>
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
                <table id="purchases-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 56px;">ID</th>
                        <th>Reference</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Qty</th>
                        <th>Unit Cost</th>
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

    @include('purchases.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        var basePdfUrl = "{{ route('exportPDF.purchasesAll') }}";
        var baseExcelUrl = "{{ route('exportExcel.purchasesAll') }}";

        function syncExportLinks() {
            var params = $.param({
                date_from: $('#filter-date-from').val() || undefined,
                date_to: $('#filter-date-to').val() || undefined
            });
            var suffix = params ? ('?' + params) : '';
            $('#export-in-pdf').attr('href', basePdfUrl + suffix);
            $('#export-in-excel').attr('href', baseExcelUrl + suffix);
        }

        function updateLineTotal() {
            var qty = parseInt($('#qty').val(), 10) || 0;
            var price = parseInt($('#unit_price').val(), 10) || 0;
            $('#line-total-display').text((qty * price).toLocaleString());
        }

        var purchasesTable = initCrudPage({
            tableSelector: '#purchases-table',
            ajaxUrl: "{{ route('api.purchases') }}",
            ajaxData: function (d) {
                d.date_from = $('#filter-date-from').val();
                d.date_to = $('#filter-date-to').val();
            },
            resourceUrl: "{{ url('purchases') }}",
            addTitle: 'Record Purchase',
            editTitle: 'Edit Purchase',
            deleteWarning: 'Deleting this purchase will deduct the purchased quantity from product stock.',
            emptyMessage: 'No purchases match the current filters.',
            fields: ['reference_no', 'product_id', 'supplier_id', 'qty', 'unit_price', 'date', 'notes'],
            onAdd: function ($form) {
                $form.find('#date').val(new Date().toISOString().slice(0, 10));
                $form.find('#unit_price').val('');
                updateLineTotal();
            },
            onEdit: function () {
                updateLineTotal();
            },
            columns: [
                {data: 'id', name: 'purchases.id'},
                {data: 'reference_no', name: 'purchases.reference_no', className: 'ims-num'},
                {data: 'product_name', name: 'product.name'},
                {data: 'supplier_name', name: 'supplier.name'},
                {data: 'qty', name: 'purchases.qty', className: 'ims-num'},
                {data: 'unit_price', name: 'purchases.unit_price', className: 'ims-num'},
                {data: 'total_price', name: 'purchases.total_price', className: 'ims-num'},
                {data: 'date', name: 'purchases.date', className: 'ims-num'},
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
            purchasesTable.ajax.reload();
        });

        $('#filter-reset').on('click', function () {
            $('#filter-date-from').val('');
            $('#filter-date-to').val('');
            syncExportLinks();
            purchasesTable.ajax.reload();
        });

        (function () {
            var params = new URLSearchParams(window.location.search);
            var restockId = params.get('restock');
            if (restockId && $('#product_id option[value="' + restockId + '"]').length) {
                addForm();
                $('#product_id').val(restockId).trigger('change');
            }
        })();
    </script>
@endsection
