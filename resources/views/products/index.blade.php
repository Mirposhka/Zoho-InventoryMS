@extends('layouts.master')

@section('title', 'Products | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Products</h1>
                <p class="ims-page-subtitle">Manage SKUs, unit pricing, reorder thresholds, and stock levels. <span class="ims-kbd-hint"><kbd>/</kbd> search &middot; <kbd>n</kbd> new</span></p>
            </div>
            <div class="ims-actions">
                <a id="export-products-pdf" href="{{ route('exportPDF.productsAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a id="export-products-excel" href="{{ route('exportExcel.productsAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Add Product</button>
            </div>
        </div>

        <div class="ims-filter-bar">
            <div class="ims-filter-group">
                <label for="filter-category">Category</label>
                <select id="filter-category" class="form-control">
                    <option value="">All categories</option>
                    @foreach($category as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="ims-filter-group">
                <label for="filter-stock">Stock Status</label>
                <select id="filter-stock" class="form-control">
                    <option value="">All stock levels</option>
                    <option value="in_stock">Healthy (&gt; reorder level)</option>
                    <option value="low_stock">Low stock (&le; reorder level)</option>
                    <option value="out_of_stock">Out of stock (0)</option>
                </select>
            </div>

            <div>
                <button type="button" id="filter-reset" class="btn btn-default" style="height: 32px; padding: 4px 12px;">Reset</button>
            </div>
        </div>

        <div class="box-body">
            <div class="table-responsive">
                <table id="products-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 56px;">ID</th>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Image</th>
                        <th style="width: 205px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('products.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        var previewObjectUrl = null;
        var basePdfUrl = "{{ route('exportPDF.productsAll') }}";
        var baseExcelUrl = "{{ route('exportExcel.productsAll') }}";

        function revokePreviewUrl() {
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }
        }

        function syncExportLinks() {
            var params = $.param({
                category_id: $('#filter-category').val() || undefined,
                stock_status: $('#filter-stock').val() || undefined
            });
            var suffix = params ? ('?' + params) : '';
            $('#export-products-pdf').attr('href', basePdfUrl + suffix);
            $('#export-products-excel').attr('href', baseExcelUrl + suffix);
        }

        var productsTable = initCrudPage({
            tableSelector: '#products-table',
            ajaxUrl: "{{ route('api.products') }}",
            ajaxData: function (d) {
                d.category_id = $('#filter-category').val();
                d.stock_status = $('#filter-stock').val();
            },
            resourceUrl: "{{ url('products') }}",
            addTitle: 'Add Product',
            editTitle: 'Edit Product',
            emptyMessage: 'No products match the current filters.',
            fields: ['sku', 'name', 'price', 'qty', 'unit', 'reorder_level', 'category_id'],
            onAdd: function ($form) {
                revokePreviewUrl();
                $form.find('#unit').val('pcs');
                $form.find('#reorder_level').val(5);
                $('#image-preview-wrap').addClass('hidden');
                $('#remove-image-wrap').addClass('hidden');
                $('#remove_image').prop('checked', false);
                $('#image-preview').attr('src', '');
            },
            onEdit: function (data, $form) {
                revokePreviewUrl();
                $form.find('#unit').val(data.unit || 'pcs');
                $form.find('#reorder_level').val(data.reorder_level ?? 5);
                $('#remove_image').prop('checked', false);
                if (data.image) {
                    $('#image-preview').attr('src', data.image);
                    $('#image-preview-wrap').removeClass('hidden');
                    $('#remove-image-wrap').removeClass('hidden');
                } else {
                    $('#image-preview-wrap').addClass('hidden');
                    $('#remove-image-wrap').addClass('hidden');
                    $('#image-preview').attr('src', '');
                }
            },
            columns: [
                {data: 'id', name: 'products.id'},
                {data: 'sku', name: 'products.sku', className: 'ims-num'},
                {data: 'product_link', name: 'products.name'},
                {data: 'category_name', name: 'category.name'},
                {data: 'price', name: 'products.price', className: 'ims-num'},
                {data: 'qty', name: 'products.qty', className: 'ims-num'},
                {data: 'show_photo', name: 'show_photo', orderable: false, searchable: false},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ]
        });

        $('#image').on('change', function () {
            revokePreviewUrl();
            var file = this.files && this.files[0];
            if (file) {
                previewObjectUrl = URL.createObjectURL(file);
                $('#image-preview').attr('src', previewObjectUrl);
                $('#image-preview-wrap').removeClass('hidden');
                $('#remove_image').prop('checked', false);
            }
        });

        $('#filter-category, #filter-stock').on('change', function () {
            syncExportLinks();
            productsTable.ajax.reload();
        });

        $('#filter-reset').on('click', function () {
            $('#filter-category').val('');
            $('#filter-stock').val('');
            syncExportLinks();
            productsTable.ajax.reload();
        });
    </script>
@endsection
