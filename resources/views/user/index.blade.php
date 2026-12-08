@extends('layouts.master')

@section('title', 'System Users | Inventory MS')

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

    <div class="box">
        <div class="ims-page-header">
            <div>
                <h1 class="ims-page-title">System Users</h1>
                <p class="ims-page-subtitle">Manage administrator and staff accounts.</p>
            </div>
            <div class="ims-actions">
                <button type="button" onclick="addForm()" class="btn btn-primary"><i class="fa fa-plus"></i> Add User</button>
            </div>
        </div>

        <div class="box-body">
            <div class="table-responsive">
                <table id="user-table" class="table table-hover">
                    <thead>
                    <tr>
                        <th style="width: 64px;">ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th style="width: 110px;">Role</th>
                        <th style="width: 150px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('user.form')
@endsection

@section('bot')
    <script src="{{ asset('assets/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <script>
        initCrudPage({
            tableSelector: '#user-table',
            ajaxUrl: "{{ route('api.users') }}",
            resourceUrl: "{{ url('user') }}",
            addTitle: 'Add User',
            editTitle: 'Edit User',
            emptyMessage: 'No users found.',
            fields: ['name', 'email', 'role'],
            onAdd: function ($form) {
                $form.find('#role').val('staff');
                $form.find('#password').prop('required', true).attr('placeholder', 'Minimum 6 characters');
                $form.find('#password-hint').text('Required for new accounts (min. 6 characters).');
            },
            onEdit: function (data, $form) {
                $form.find('#password').val('').prop('required', false).attr('placeholder', 'Leave blank to keep current password');
                $form.find('#password-hint').text('Leave blank to keep the existing password.');
            },
            columns: [
                {data: 'id', name: 'id'},
                {data: 'name', name: 'name'},
                {data: 'email', name: 'email'},
                {data: 'role', name: 'role'},
                {data: 'action', name: 'action', orderable: false, searchable: false}
            ]
        });
    </script>
@endsection
