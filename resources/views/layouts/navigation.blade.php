@php
    $navigationUser = auth()->user();
    $navigationProfileImage = $navigationUser?->profileImage();
    $navigationProfileImageVersion = $navigationProfileImage
        ? sha1($navigationProfileImage->url)
        : null;
    $showUserNotifications = auth()->check()
        && ! \App\Support\AdminDashboardAccess::isSuperAdmin(auth()->user());
    $unreadNotificationCount = $showUserNotifications
        ? auth()->user()->unreadNotifications()->count()
        : 0;
@endphp

<header x-data="{
        mobileMenuOpen: false,
        accountOpen: false
    }" class="sticky top-0 z-50 w-full border-b border-slate-200 bg-white shadow-sm">
    <div class="mx-auto flex h-18 max-w-[1440px] items-center justify-between gap-8 px-6 sm:px-8 lg:px-12">
        {{-- Brand --}}
        <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-3" aria-label="Foundation home">

            <span
                class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#1F4730] text-white shadow-sm transition duration-300 group-hover:-rotate-3 group-hover:shadow-md">
                <x-icon name="layers" class="h-5 w-5" />
            </span>

            <span class="leading-tight">
                <span class="block text-lg font-extrabold tracking-tight text-slate-950">
                    Foundation
                </span>
                <span class="mt-0.5 block text-[10px] font-semibold tracking-[0.12em] text-slate-500 uppercase">
                    Community &amp; Education Aid
                </span>
            </span>
        </a>

        {{-- Desktop Navigation --}}
        <nav aria-label="Primary navigation" class="hidden items-center gap-1 lg:flex">

            @foreach ([
            ['label' => 'Home', 'route' => 'home'],
            ['label' => 'Projects', 'route' => 'public.projects.index'],
            ['label' => 'About', 'route' => 'public.about'],
            ['label' => 'Contact', 'route' => 'public.contact'],
            ] as $item)
            <a href="{{ route($item['route']) }}"
                @class([ 'relative rounded-xl px-4 py-2.5 text-sm font-semibold transition duration-200'
                , 'bg-emerald-50 text-[#1F4730]'=> request()->routeIs($item['route']),
                'text-slate-600 hover:bg-slate-50 hover:text-[#1F4730]' => ! request()->routeIs($item['route']),
                ])>
                {{ $item['label'] }}
            </a>
            @endforeach

            <a href="{{ route('join-our-team') }}"
                @class([ 'ml-2 inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition duration-200'
                , 'bg-emerald-50 text-[#1F4730]'=> request()->routeIs('join-our-team'),
                'text-slate-600 hover:bg-slate-50 hover:text-[#1F4730]' => !
                request()->routeIs('join-our-team'),
                ])>
                Join Our Team
                <x-icon name="arrow-up-right" class="h-4 w-4" />
            </a>
        </nav>

        {{-- Desktop Account --}}
        <div class="hidden shrink-0 items-center gap-3 lg:flex">

            @guest
            <a href="{{ route('login') }}"
                class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-[#1F4730]">
                Log in
            </a>

            <a href="{{ route('register') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] hover:shadow-md">
                Get Started
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
            @else
            @if ($showUserNotifications)
                <a href="{{ route('notifications.index') }}"
                    aria-label="Notifications{{ $unreadNotificationCount ? ', '.$unreadNotificationCount.' unread' : '' }}"
                    title="Notifications"
                    class="icon-button relative shrink-0">
                    <x-icon name="bell" class="h-5 w-5" />
                    @if ($unreadNotificationCount > 0)
                        <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] font-bold leading-none text-white">
                            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                        </span>
                    @endif
                </a>
            @endif
            <div class="relative">
                <button type="button" @click="accountOpen = !accountOpen" @click.outside="accountOpen = false"
                    :aria-expanded="accountOpen" aria-label="Open account menu"
                    class="group flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white py-1.5 pl-1.5 pr-3 transition hover:border-emerald-200 hover:bg-emerald-50/50">

                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#1F4730] text-sm font-bold text-white shadow-sm">
                        @if ($navigationProfileImage)
                            <img src="{{ route('profile.image', ['user' => $navigationUser]) }}?v={{ $navigationProfileImageVersion }}"
                                alt="" class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                        @endif
                    </span>

                    <span class="max-w-28 text-left">
                        <span class="block truncate text-sm font-bold text-slate-800">
                            {{ auth()->user()->name ?: auth()->user()->email }}
                        </span>
                        <span class="block text-[11px] text-slate-500">
                            My Account
                        </span>
                    </span>

                    <x-icon name="chevron-down" class="h-4 w-4 text-slate-400 transition duration-200"
                        x-bind:class="{ 'rotate-180': accountOpen }" />
                </button>

                {{-- Account Dropdown --}}
                <div x-show="accountOpen" x-cloak x-transition.origin.top.right
                    class="absolute right-0 top-full z-50 mt-3 w-64 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-900/10">

                    <div class="border-b border-slate-100 px-3 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            My Workspace
                        </p>
                        <p class="mt-1 truncate text-sm font-bold text-slate-800">
                            {{ auth()->user()->name ?: auth()->user()->email }}
                        </p>
                    </div>

                    @can('submit assistance applications')
                    <a href="{{ route('financial-assistance-applications.index') }}"
                        class="mt-2 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-[#1F4730]">
                        <x-icon name="hand-heart" class="h-5 w-5" />
                        My Aid Applications
                    </a>
                    @endcan

                    @can('create', \App\Models\RoleRequestApplication::class)
                    <a href="{{ route('role-applications.index') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-[#1F4730]">
                        <x-icon name="clipboard-list" class="h-5 w-5" />
                        My Role Applications
                    </a>
                    @endcan

                    <a href="{{ route('donations.mine') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-[#1F4730]">
                        <x-icon name="hand-heart" class="h-5 w-5" />
                        My Donations
                    </a>

                    @can('review assistance applications')
                    <a href="{{ route('financial-assistance-applications.review') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-emerald-50 hover:text-[#1F4730]">
                        <x-icon name="clipboard-check" class="h-5 w-5" />
                        Review Assistance
                    </a>
                    @endcan

                    <div class="my-2 border-t border-slate-100"></div>

                    <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                        <x-icon name="user-round" class="h-5 w-5" />
                        Profile Settings
                    </a>

                    @if (\Illuminate\Support\Facades\Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                            <x-icon name="log-out" class="h-5 w-5" />
                            Log out
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endguest
        </div>

        {{-- Mobile Menu Button --}}
        <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()"
            aria-controls="mobile-navigation"
            :aria-label="mobileMenuOpen ? 'Close navigation menu' : 'Open navigation menu'"
            class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-[#1F4730] lg:hidden">

            <x-icon name="menu" x-show="!mobileMenuOpen" class="h-5 w-5" />
            <x-icon name="x" x-show="mobileMenuOpen" x-cloak class="h-5 w-5" />
        </button>
    </div>

    {{-- Mobile Navigation --}}
    <div id="mobile-navigation" x-show="mobileMenuOpen" x-cloak x-transition.opacity
        class="border-t border-slate-200/80 bg-white px-4 pb-6 pt-4 shadow-lg shadow-slate-900/5 lg:hidden sm:px-6">

        <nav aria-label="Mobile navigation" class="flex flex-col gap-1">

            @foreach ([
            ['label' => 'Home', 'route' => 'home', 'icon' => 'house'],
            ['label' => 'Projects', 'route' => 'public.projects.index', 'icon' => 'folder-open'],
            ['label' => 'About', 'route' => 'public.about', 'icon' => 'info'],
            ['label' => 'Contact', 'route' => 'public.contact', 'icon' => 'mail'],
            ['label' => 'Join Our Team', 'route' => 'join-our-team', 'icon' => 'users'],
            ] as $item)
            <a href="{{ route($item['route']) }}" @click="mobileMenuOpen = false"
                @class([ 'flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition'
                , 'bg-emerald-50 text-[#1F4730]'=> request()->routeIs($item['route']),
                'text-slate-600 hover:bg-slate-50 hover:text-[#1F4730]' => ! request()->routeIs($item['route']),
                ])>
                <x-icon :name="$item['icon']" class="h-5 w-5" />
                {{ $item['label'] }}
            </a>
            @endforeach
        </nav>

        <div class="mt-4 border-t border-slate-100 pt-4">

            @guest
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ route('login') }}"
                    class="flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Log in
                </a>

                <a href="{{ route('register') }}"
                    class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923]">
                    Get Started
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            @else
            <div class="mb-3 flex items-center gap-3 rounded-2xl bg-emerald-50/70 p-3">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#1F4730] font-bold text-white">
                    @if ($navigationProfileImage)
                        <img src="{{ route('profile.image', ['user' => $navigationUser]) }}?v={{ $navigationProfileImageVersion }}"
                            alt="" class="h-full w-full object-cover">
                    @else
                        {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                    @endif
                </span>

                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold text-slate-800">
                        {{ auth()->user()->name ?: auth()->user()->email }}
                    </span>
                    <span class="text-xs text-slate-500">My Account</span>
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                @if ($showUserNotifications)
                    <a href="{{ route('notifications.index') }}"
                        class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white p-3 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50">
                        <span class="relative">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($unreadNotificationCount > 0)
                                <span class="absolute -right-2 -top-2 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-emerald-700 px-1 text-[9px] font-bold leading-none text-white">
                                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                                </span>
                            @endif
                        </span>
                        Notifications
                    </a>
                @endif

                @can('submit assistance applications')
                <a href="{{ route('financial-assistance-applications.index') }}"
                    class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white p-3 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50">
                    <x-icon name="hand-heart" class="h-5 w-5" />
                    My Aid
                </a>
                @endcan

                <a href="{{ route('donations.mine') }}"
                    class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white p-3 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50">
                    <x-icon name="hand-heart" class="h-5 w-5" />
                    My Donations
                </a>

                @can('create', \App\Models\RoleRequestApplication::class)
                <a href="{{ route('role-applications.index') }}"
                    class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-white p-3 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50">
                    <x-icon name="clipboard-list" class="h-5 w-5" />
                    My Role
                </a>
                @endcan
            </div>

            @can('review assistance applications')
            <a href="{{ route('financial-assistance-applications.review') }}"
                class="mt-2 flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                <x-icon name="clipboard-check" class="h-5 w-5" />
                Review Assistance
            </a>
            @endcan

            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="mt-2 flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                <x-icon name="user-round" class="h-5 w-5" />
                Profile Settings
            </a>

            @if (\Illuminate\Support\Facades\Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit"
                    class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-red-100 px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                    <x-icon name="log-out" class="h-4 w-4" />
                    Log out
                </button>
            </form>
            @endif
            @endguest
        </div>
    </div>
</header>