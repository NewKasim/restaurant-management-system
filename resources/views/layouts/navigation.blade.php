<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-9 text-lg" />
                    </a>
                    <span class="ms-2 hidden 2xl:inline font-semibold text-gray-800 truncate max-w-[12rem]">{{ setting('restaurant_name') }}</span>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-6 xl:-my-px xl:ms-6 xl:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @can('viewAny', App\Models\Order::class)
                        <x-nav-link :href="route('orders.index')" :active="request()->routeIs('orders.*')">
                            {{ __('Orders') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\Invoice::class)
                        <x-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.*')">
                            {{ __('Invoices') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\Payment::class)
                        <x-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.index')">
                            {{ __('Payments') }}
                        </x-nav-link>
                    @endcan
                    @can('view-reports')
                        <x-nav-link :href="route('reports.sales')" :active="request()->routeIs('reports.*')">
                            {{ __('Reports') }}
                        </x-nav-link>
                    @endcan
                    @can('view-kitchen')
                        <x-nav-link :href="route('kitchen.index')" :active="request()->routeIs('kitchen.*')">
                            {{ __('Kitchen') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\Customer::class)
                        <x-nav-link :href="route('customers.index')" :active="request()->routeIs('customers.*')">
                            {{ __('Customers') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\Ingredient::class)
                        <x-nav-link :href="route('inventory.ingredients.index')" :active="request()->routeIs('inventory.*')">
                            {{ __('Inventory') }}
                            @if ($lowStockCount ?? 0)
                                <span class="ms-1 px-1.5 rounded-full bg-red-500 text-white text-xs" title="{{ __('Low stock') }}">{{ $lowStockCount }}</span>
                            @endif
                        </x-nav-link>
                    @endcan
                    @can('viewStaff', App\Models\User::class)
                        <x-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                            {{ __('Staff') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\RestaurantTable::class)
                        <x-nav-link :href="route('tables.index')" :active="request()->routeIs('tables.*', 'reservations.*')">
                            {{ __('Tables') }}
                        </x-nav-link>
                    @endcan
                    @can('viewAny', App\Models\MenuItem::class)
                        <x-nav-link :href="route('menu.items.index')" :active="request()->routeIs('menu.*')">
                            {{ __('Menu') }}
                        </x-nav-link>
                    @endcan
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden xl:flex xl:items-center xl:ms-4">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>
                            <x-role-badge :user="Auth::user()" class="ms-2" />

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('my-attendance.index')">
                            {{ __('My attendance') }}
                        </x-dropdown-link>
                        @can('manage settings')
                            <x-dropdown-link :href="route('settings.edit')">
                                {{ __('Restaurant settings') }}
                            </x-dropdown-link>
                        @endcan
                        @can('manage users')
                            <x-dropdown-link :href="route('admin.users.index')">
                                {{ __('Users & roles') }}
                            </x-dropdown-link>
                        @endcan

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center xl:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden xl:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @can('viewAny', App\Models\Order::class)
                <x-responsive-nav-link :href="route('orders.index')" :active="request()->routeIs('orders.*')">
                    {{ __('Orders') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\Invoice::class)
                <x-responsive-nav-link :href="route('invoices.index')" :active="request()->routeIs('invoices.*')">
                    {{ __('Invoices') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\Payment::class)
                <x-responsive-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.index')">
                    {{ __('Payments') }}
                </x-responsive-nav-link>
            @endcan
            @can('view-reports')
                <x-responsive-nav-link :href="route('reports.sales')" :active="request()->routeIs('reports.*')">
                    {{ __('Reports') }}
                </x-responsive-nav-link>
            @endcan
            @can('view-kitchen')
                <x-responsive-nav-link :href="route('kitchen.index')" :active="request()->routeIs('kitchen.*')">
                    {{ __('Kitchen') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\Customer::class)
                <x-responsive-nav-link :href="route('customers.index')" :active="request()->routeIs('customers.*')">
                    {{ __('Customers') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\Ingredient::class)
                <x-responsive-nav-link :href="route('inventory.ingredients.index')" :active="request()->routeIs('inventory.*')">
                    {{ __('Inventory') }}
                    @if ($lowStockCount ?? 0)
                        <span class="ms-1 px-1.5 rounded-full bg-red-500 text-white text-xs">{{ $lowStockCount }}</span>
                    @endif
                </x-responsive-nav-link>
            @endcan
            @can('viewStaff', App\Models\User::class)
                <x-responsive-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                    {{ __('Staff') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\RestaurantTable::class)
                <x-responsive-nav-link :href="route('tables.index')" :active="request()->routeIs('tables.*', 'reservations.*')">
                    {{ __('Tables') }}
                </x-responsive-nav-link>
            @endcan
            @can('viewAny', App\Models\MenuItem::class)
                <x-responsive-nav-link :href="route('menu.items.index')" :active="request()->routeIs('menu.*')">
                    {{ __('Menu') }}
                </x-responsive-nav-link>
            @endcan
            @can('manage settings')
                <x-responsive-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')">
                    {{ __('Settings') }}
                </x-responsive-nav-link>
            @endcan
            @can('manage users')
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                    {{ __('Users') }}
                </x-responsive-nav-link>
            @endcan
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                <x-role-badge :user="Auth::user()" class="mt-1" />
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('my-attendance.index')">
                    {{ __('My attendance') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
