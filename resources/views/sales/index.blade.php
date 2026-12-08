@extends('layouts.master')

@section('title', 'Sales Representatives | Inventory MS')

@section('top')
    <link rel="stylesheet" href="{{ asset('assets/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible" role="status">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error') || $errors->has('file'))
        <div class="alert alert-danger alert-dismissible" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            {{ session('error') ?: $errors->first('file') }}
        </div>
    @endif

    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">Sales Representatives</h1>
                <p class="ims-page-subtitle">Manage sales team directory and bulk-import records. <span class="ims-kbd-hint"><kbd>/</kbd> search &middot; <kbd>n</kbd> new</span></p>
            </div>
            <div class="ims-actions">
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-import"><i class="fa fa-upload"></i> Import Excel</button>
                <a href="{{ route('exportPDF.salesAll') }}" class="btn btn-default"><i class="fa fa-file-pdf-o"></i> Export PDF</a>
                <a href="{{ route('exportExcel.salesAll') }}" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Export Excel</a>
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Add Sales Rep</button>
            </div>
        </div>

        <div class="box-body">
            <div class="table-responsive">
                <table id="sales-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 64px;">ID</th>
                        <th>Name</th>
                        <th>Address</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('sales.form_import')
    @include('sales.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        initCrudPage({
            tableSelector: '#sales-table',
            ajaxUrl: "{{ route('api.sales') }}",
            resourceUrl: "{{ url('sales') }}",
            addTitle: 'Add Sales Representative',
            editTitle: 'Edit Sales Representative',
            emptyMessage: 'No sales representatives yet. Click "Add Sales Rep" or "Import Excel".',
            fields: ['name', 'address', 'email', 'phone'],
            columns: [
                {data: 'id', name: 'id'},
                {data: 'name', name: 'name'},
                {data: 'address', name: 'address'},
                {data: 'email', name: 'email'},
                {data: 'phone', name: 'phone'},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ]
        });
    </script>
@endsection
