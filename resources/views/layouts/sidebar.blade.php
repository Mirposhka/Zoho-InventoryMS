<aside class="main-sidebar">
    <section class="sidebar">
        <div class="user-panel">
            <div class="pull-left image">
                <img src="{{ asset('user-profile.png') }}" class="img-circle" alt="{{ Auth::user()->name }}">
            </div>
            <div class="pull-left info">
                <p>{{ Auth::user()->name }}</p>
                <span class="ims-sidebar-role">{{ ucfirst(Auth::user()->role) }}</span>
            </div>
        </div>

        <ul class="sidebar-menu" data-widget="tree">
            <li class="header">Overview</li>
            <li class="{{ request()->routeIs('home') ? 'active' : '' }}">
                <a href="{{ route('home') }}"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a>
            </li>
            <li class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <a href="{{ route('reports.index') }}"><i class="fa fa-bar-chart"></i> <span>Reports</span></a>
            </li>

            <li class="header">Inventory</li>
            <li class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <a href="{{ route('categories.index') }}"><i class="fa fa-tags"></i> <span>Categories</span></a>
            </li>
            <li class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
                <a href="{{ route('products.index') }}"><i class="fa fa-cubes"></i> <span>Products</span></a>
            </li>
            <li class="{{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                <a href="{{ route('purchases.index') }}"><i class="fa fa-arrow-down"></i> <span>Purchases</span></a>
            </li>
            <li class="{{ request()->routeIs('outgoing.*') ? 'active' : '' }}">
                <a href="{{ route('outgoing.index') }}"><i class="fa fa-arrow-up"></i> <span>Outgoing</span></a>
            </li>
            <li class="{{ request()->routeIs('stockMovements.*') ? 'active' : '' }}">
                <a href="{{ route('stockMovements.index') }}"><i class="fa fa-history"></i> <span>Stock Ledger</span></a>
            </li>

            <li class="header">Directory</li>
            <li class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <a href="{{ route('customers.index') }}"><i class="fa fa-users"></i> <span>Customers</span></a>
            </li>
            <li class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <a href="{{ route('suppliers.index') }}"><i class="fa fa-truck"></i> <span>Suppliers</span></a>
            </li>
            <li class="{{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <a href="{{ route('sales.index') }}"><i class="fa fa-briefcase"></i> <span>Sales Reps</span></a>
            </li>

            @if(Auth::user()->role === 'admin')
                <li class="header">Administration</li>
                <li class="{{ request()->routeIs('user.*') || request()->routeIs('register') ? 'active' : '' }}">
                    <a href="{{ route('user.index') }}"><i class="fa fa-shield"></i> <span>System Users</span></a>
                </li>
            @endif
        </ul>
    </section>
</aside>
