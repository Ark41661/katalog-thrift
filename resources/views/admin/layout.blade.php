<x-layouts.dashboard
    role="admin"
    :title="trim($__env->yieldContent('title', 'Admin Panel'))"
    :active="request()->routeIs('admin.treasury.*') ? 'treasury' : (request()->routeIs('admin.sales.*') ? 'sales' : (request()->routeIs('admin.commission.*') ? 'commission' : (request()->routeIs('admin.payouts.*') ? 'payouts' : 'dashboard')))"
>
    <div class="card-surface p-5 sm:p-6">
        @yield('content')
    </div>
</x-layouts.dashboard>
