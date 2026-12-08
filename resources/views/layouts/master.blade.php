<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', 'Inventory Management System')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="{{ asset('assets/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/bower_components/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/AdminLTE.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/dist/css/skins/skin-green.min.css') }}">

    @yield('top')

    <link rel="stylesheet" href="{{ asset('css/ims.css') }}">
</head>
<body class="hold-transition skin-green sidebar-mini">
<div class="wrapper">

    <header class="main-header">
        <a href="{{ route('home') }}" class="logo">
            <span class="logo-mini"><b>IMS</b></span>
            <span class="logo-lg"><b>Inventory</b> MS</span>
        </a>

        <nav class="navbar navbar-static-top" role="navigation">
            <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
                <span class="sr-only">Toggle navigation</span>
            </a>

            <div class="navbar-custom-menu">
                <ul class="nav navbar-nav">
                    <li>
                        <button type="button" id="ims-cmd-trigger" class="ims-cmd-trigger" data-toggle="modal" data-target="#modal-command-palette">
                            <i class="fa fa-search" aria-hidden="true"></i>
                            <span class="hidden-xs">Search or jump...</span>
                            <kbd class="hidden-xs">Ctrl K</kbd>
                        </button>
                    </li>
                    <li class="dropdown user user-menu">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                            <img src="{{ asset('user-profile.png') }}" class="user-image" alt="{{ Auth::user()->name }}">
                            <span class="hidden-xs">{{ Auth::user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="user-header">
                                <img src="{{ asset('user-profile.png') }}" class="img-circle" alt="{{ Auth::user()->name }}">
                                <p>
                                    {{ Auth::user()->name }}
                                    <small>{{ Auth::user()->email }} &middot; {{ ucfirst(Auth::user()->role) }}</small>
                                </p>
                            </li>
                            <li class="user-footer">
                                <div class="pull-left">
                                    <button type="button"
                                            class="btn btn-default btn-flat"
                                            data-toggle="modal"
                                            data-target="#modal-password">
                                        Password
                                    </button>
                                </div>
                                <div class="pull-right">
                                    <button type="button"
                                            class="btn btn-danger ims-btn-solid btn-flat"
                                            onclick="document.getElementById('logout-form').submit();">
                                        Sign out
                                    </button>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    @include('layouts.sidebar')

    <div class="content-wrapper">
        <section class="content container-fluid">
            @yield('content')
        </section>
    </div>
</div>

<div class="modal fade" id="modal-password" tabindex="-1" role="dialog" aria-labelledby="modal-password-title" aria-hidden="true">
    <div class="modal-dialog modal-sm" style="width: 420px; max-width: 92vw;">
        <div class="modal-content">
            <form id="form-change-password" method="post" action="{{ route('account.password') }}">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h3 class="modal-title" id="modal-password-title">Change Password</h3>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger ims-form-alert hidden" role="alert"></div>

                    <div class="form-group">
                        <label for="account-current-password">Current Password</label>
                        <input type="password" class="form-control" id="account-current-password" name="current_password" required>
                        <span class="help-block with-errors"></span>
                    </div>

                    <div class="form-group">
                        <label for="account-new-password">New Password</label>
                        <input type="password" class="form-control" id="account-new-password" name="password" minlength="6" required>
                        <span class="help-block with-errors"></span>
                    </div>

                    <div class="form-group">
                        <label for="account-confirm-password">Confirm New Password</label>
                        <input type="password" class="form-control" id="account-confirm-password" name="password_confirmation" minlength="6" required>
                        <span class="help-block with-errors"></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-command-palette" tabindex="-1" role="dialog" aria-label="Quick search and commands" aria-hidden="true"
     data-search-url="{{ route('api.globalSearch') }}"
     data-quick-actions="{{ json_encode([
         ['group' => 'Quick Actions', 'title' => 'Record Purchase', 'meta' => 'Incoming stock delivery', 'url' => route('purchases.index')],
         ['group' => 'Quick Actions', 'title' => 'Record Outgoing', 'meta' => 'Dispatch order to customer', 'url' => route('outgoing.index')],
         ['group' => 'Quick Actions', 'title' => 'Adjust Stock', 'meta' => 'Manual count, damage, or shrinkage', 'url' => route('stockMovements.index', ['adjust' => 1])],
         ['group' => 'Quick Actions', 'title' => 'Inventory Reports', 'meta' => 'Valuation, top movers & dead stock', 'url' => route('reports.index')],
         ['group' => 'Quick Actions', 'title' => 'Products Catalog', 'meta' => 'Manage SKUs and reorder levels', 'url' => route('products.index')],
     ]) }}">
    <div class="modal-dialog" style="margin-top: 10vh;">
        <div class="modal-content ims-cmd-modal">
            <div class="ims-cmd-input-wrap">
                <i class="fa fa-search" aria-hidden="true"></i>
                <input type="text" id="ims-cmd-input" class="ims-cmd-input" placeholder="Search products, SKU, customers, suppliers, or actions..." autocomplete="off">
                <kbd>ESC</kbd>
            </div>
            <div id="ims-cmd-results" class="ims-cmd-results" role="listbox"></div>
        </div>
    </div>
</div>

<div id="ims-toast-stack" class="ims-toast-stack" aria-live="polite" aria-atomic="true"></div>

<script src="{{ asset('assets/bower_components/jquery/dist/jquery.min.js') }}"></script>
<script src="{{ asset('assets/bower_components/bootstrap/dist/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/sweetalert2/sweetalert2.min.js') }}"></script>
<script src="{{ asset('assets/dist/js/adminlte.min.js') }}"></script>
<script src="{{ asset('js/ims-crud.js') }}"></script>

@yield('bot')
</body>
</html>
