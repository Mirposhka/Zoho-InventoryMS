@extends('layouts.master')

@section('title', 'Categories | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Categories</h1>
                <p class="ims-page-subtitle">Organize products into catalog categories.</p>
            </div>
            <div class="ims-actions">
                <a href="{{ route('exportPDF.categoriesAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a href="{{ route('exportExcel.categoriesAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Add Category</button>
            </div>
        </div>

        <div class="box-body">
            <div class="table-responsive">
                <table id="categories-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 72px;">ID</th>
                        <th>Name</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('categories.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        initCrudPage({
            tableSelector: '#categories-table',
            ajaxUrl: "{{ route('api.categories') }}",
            resourceUrl: "{{ url('categories') }}",
            addTitle: 'Add Category',
            editTitle: 'Edit Category',
            emptyMessage: 'No categories yet. Click "Add Category" to create one.',
            fields: ['name'],
            columns: [
                {data: 'id', name: 'id'},
                {data: 'name', name: 'name'},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ]
        });
    </script>
@endsection
