@php
    $tenantsActive = request()->routeIs('tenants.*');
    $housesActive = request()->routeIs('houses.*');
    $contractsActive = request()->routeIs('contracts.*');
    $expensesActive = request()->routeIs('expense.*');
    $usersActive = request()->routeIs('roles.*', 'users.*');
    $mastersActive = request()->routeIs('expense-categories.*', 'contract-templates.*', 'reminders.*', 'configurations.*');
    $paymentsActive = request()->routeIs('payments.*') && ! request()->routeIs('payments.register');
    $paymentsRegisterActive = request()->routeIs('payments.register');
@endphp

<li class="nav-item">
    <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
        <i class="nav-icon bi bi-speedometer2"></i>
        <p>{{ __('Dashboard') }}</p>
    </a>
</li>

@can('View Houses')
    <li class="nav-item">
        <a href="{{ route('houses.index') }}" class="nav-link {{ $housesActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-houses"></i>
            <p>{{ __('Houses') }}</p>
        </a>
    </li>
@endcan

@can('View Tenants')
    <li class="nav-item">
        <a href="{{ route('tenants.index') }}" class="nav-link {{ $tenantsActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-people"></i>
            <p>{{ __('Tenants') }}</p>
        </a>
    </li>
@endcan

@can('View Houses')
    <li class="nav-item">
        <a href="{{ route('contracts.index') }}" class="nav-link {{ $contractsActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-file-earmark-text"></i>
            <p>{{ __('Contracts') }}</p>
        </a>
    </li>
@endcan

@canany(['View Payments', 'Record Payments', 'Manage Payments'])
    <li class="nav-item">
        <a href="{{ route('payments.index') }}" class="nav-link {{ $paymentsActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-cash-stack"></i>
            <p>{{ __('Payments') }}</p>
        </a>
    </li>
@endcanany

@can('View Payments')
    <li class="nav-item">
        <a href="{{ route('payments.register') }}" class="nav-link {{ $paymentsRegisterActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-table"></i>
            <p>{{ __('Register') }}</p>
        </a>
    </li>
@endcan

@canany(['View Expense Management', 'View Expenses', 'Add Expenses', 'Edit Expenses'])
    <li class="nav-item">
        <a href="{{ route('expense.index') }}" class="nav-link {{ $expensesActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-wallet2"></i>
            <p>{{ __('Expenses') }}</p>
        </a>
    </li>
@endcanany

@can('View Reports')
    <li class="nav-item">
        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
            <p>{{ __('Reports') }}</p>
        </a>
    </li>
@endcan

@can('View SMS')
    <li class="nav-item">
        <a href="{{ route('sms.index') }}" class="nav-link {{ request()->routeIs('sms.*') ? 'active' : '' }}">
            <i class="nav-icon bi bi-chat-dots"></i>
            <p>{{ __('SMS') }}</p>
        </a>
    </li>
@endcan

@canany(['View Users', 'Manage Users', 'View Roles', 'Manage Roles'])
    <li class="nav-item {{ $usersActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $usersActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-person-gear"></i>
            <p>{{ __('Users') }} <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @can('View Roles')
                <li class="nav-item">
                    <a href="{{ route('roles.index') }}" class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Roles') }}</p>
                    </a>
                </li>
            @endcan
            @can('View Users')
                <li class="nav-item">
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Users') }}</p>
                    </a>
                </li>
            @endcan
        </ul>
    </li>
@endcanany

@canany(['View Expense Categories', 'Manage Expense Categories', 'View Reminders', 'View Settings'])
    <li class="nav-item {{ $mastersActive ? 'menu-open' : '' }}">
        <a href="#" class="nav-link {{ $mastersActive ? 'active' : '' }}">
            <i class="nav-icon bi bi-list-ul"></i>
            <p>{{ __('Masters') }} <i class="nav-arrow bi bi-chevron-right"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @can('View Expense Categories')
                <li class="nav-item">
                    <a href="{{ route('expense-categories.index') }}" class="nav-link {{ request()->routeIs('expense-categories.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Expense Categories') }}</p>
                    </a>
                </li>
            @endcan
            @can('View Settings')
                <li class="nav-item">
                    <a href="{{ route('contract-templates.index') }}" class="nav-link {{ request()->routeIs('contract-templates.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Contract Templates') }}</p>
                    </a>
                </li>
            @endcan
            @can('View Reminders')
                <li class="nav-item">
                    <a href="{{ route('reminders.index') }}" class="nav-link {{ request()->routeIs('reminders.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Reminders') }}</p>
                    </a>
                </li>
            @endcan
            @can('View Settings')
                <li class="nav-item">
                    <a href="{{ route('configurations.index') }}" class="nav-link {{ request()->routeIs('configurations.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>{{ __('Settings') }}</p>
                    </a>
                </li>
            @endcan
        </ul>
    </li>
@endcanany
