{{-- Bottom tab bar, phones only (hidden from 992px up, where the sidebar shows). --}}
@php
    $user = auth()->user();
    $moreActive = ['more', 'sms.*', 'payments.index', 'tenants.*', 'houses.*', 'contracts.*', 'expense.*', 'reports.*', 'reminders.*', 'roles.*', 'users.*', 'configurations.*', 'expense-categories.*', 'change-pass-form'];
    $more = ['route' => 'more', 'active' => $moreActive, 'icon' => 'bi-grid', 'iconOn' => 'bi-grid-fill', 'label' => __('More')];
    $home = ['route' => 'home', 'active' => ['home'], 'icon' => 'bi-house', 'iconOn' => 'bi-house-fill', 'label' => __('Home')];
    $houses = $user->can('View Houses')
        ? ['route' => 'houses.index', 'active' => ['houses.*'], 'icon' => 'bi-building', 'iconOn' => 'bi-building-fill', 'label' => __('Houses')] : null;
    $tenants = $user->can('View Tenants')
        ? ['route' => 'tenants.index', 'active' => ['tenants.*'], 'icon' => 'bi-people', 'iconOn' => 'bi-people-fill', 'label' => __('Tenants')] : null;

    if ($user->can('Record Payments')) {
        // Record payment is the big button in the middle. Tenants and Houses sit either side of it.
        $tabs = array_values(array_filter([
            $home,
            $houses,
            ['route' => 'payments.create', 'active' => ['payments.create'], 'icon' => 'bi-plus-lg', 'iconOn' => 'bi-plus-lg', 'label' => __('Record'), 'center' => true],
            $tenants,
            $more,
        ]));
    } else {
        $tabs = array_values(array_filter([
            $home,
            $houses,
            $tenants,
            $more,
        ]));
    }
@endphp
<nav class="ff-tabbar d-lg-none" aria-label="{{ __('Main') }}">
    @foreach ($tabs as $tab)
        @php $isActive = request()->routeIs(...$tab['active']); @endphp
        <a href="{{ route($tab['route']) }}" class="ff-tab {{ $isActive ? 'is-active' : '' }} {{ ! empty($tab['center']) ? 'ff-tab--center' : '' }}" @if ($isActive) aria-current="page" @endif>
            <span class="ff-tab__icon"><i class="bi {{ $isActive ? $tab['iconOn'] : $tab['icon'] }}" aria-hidden="true"></i></span>
            <span class="ff-tab__label">{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
