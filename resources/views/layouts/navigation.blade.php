<header x-data="{ mobileMenuOpen: false }"
    class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur">
    <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Foundation home">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#1F4730] text-white">
                <x-icon name="layers" class="h-5 w-5" />
            </span>
            <span class="leading-tight">
                <span class="block text-base font-bold tracking-tight text-slate-950">Foundation</span>
                <span class="hidden text-[11px] font-medium text-slate-500 sm:block">Community &amp; Education
                    Aid</span>
            </span>
        </a>

        <nav aria-label="Primary navigation" class="hidden items-center gap-1 lg:flex">
            <a href="{{ route('home') }}" @class([ 'rounded-lg px-3 py-2 text-sm transition'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('home'),
                'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-950' => ! request()->routeIs('home'),
                ])>
                Home
            </a>
            <a href="{{ route('public.projects.index') }}" @class([ 'rounded-lg px-3 py-2 text-sm transition'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('public.projects.index'),
                'font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#1F4730]' => !
                request()->routeIs('public.projects.index'),
                ])>
                Projects
            </a>
            <a href="{{ route('public.about') }}" @class([ 'rounded-lg px-3 py-2 text-sm transition'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('public.about'),
                'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-950' => !
                request()->routeIs('public.about'),
                ])>
                About
            </a>
            <a href="{{ route('public.contact') }}" @class([ 'rounded-lg px-3 py-2 text-sm transition'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('public.contact'),
                'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-950' => !
                request()->routeIs('public.contact'),
                ])>
                Contact
            </a>

            <a href="{{ route('join-our-team') }}" @class([ 'rounded-lg px-3 py-2 text-sm transition'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('join-our-team'),
                'font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#1F4730]' => !
                request()->routeIs('join-our-team'),
                ])>
                Join Our Team
            </a>
        </nav>

        <div class="hidden shrink-0 items-center gap-2 lg:flex">
            @guest
            <a href="{{ route('login') }}"
                class="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Log in
            </a>
            <a href="{{ route('register') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#163923]">
                Create account
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
            @else
            @can('submit assistance applications')
            <a href="{{ route('financial-assistance-applications.index') }}"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-[#1F4730]">
                My aid applications
            </a>
            @endcan
            @can('review assistance applications')
            <a href="{{ route('financial-assistance-applications.review') }}"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-[#1F4730]">
                Review assistance
            </a>
            @endcan
            <button type="button" aria-label="History" title="History"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-[#1F4730]">
                History
            </button>
            <button type="button" aria-label="Notifications" title="Notifications"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-50 hover:text-[#1F4730]">
                <x-icon name="bell" class="h-5 w-5" />
            </button>
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="max-w-36 truncate rounded-lg px-2 py-2 text-sm font-semibold text-slate-700 transition hover:text-[#1F4730]">
                {{ auth()->user()->name ?: auth()->user()->email }}
            </a>
            @if (\Illuminate\Support\Facades\Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-950">
                    Log out
                </button>
            </form>
            @endif
            @endguest
        </div>

        <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()"
            aria-controls="mobile-navigation"
            :aria-label="mobileMenuOpen ? 'Close navigation menu' : 'Open navigation menu'"
            class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-50 lg:hidden">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"
                aria-hidden="true">
                <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round"
                    d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                <path x-show="mobileMenuOpen" x-cloak stroke-linecap="round" stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div id="mobile-navigation" x-show="mobileMenuOpen" x-cloak x-transition.opacity
        class="border-t border-slate-200 bg-white px-4 pb-5 pt-3 lg:hidden">
        <nav aria-label="Mobile navigation" class="flex flex-col gap-1">
            <a href="{{ route('home') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Home
            </a>
            <a href="{{ route('public.projects.index') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Projects
            </a>
            <a href="{{ route('public.about') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                About
            </a>
            <a href="{{ route('public.contact') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Contact
            </a>
            <a href="{{ route('join-our-team') }}" @click="mobileMenuOpen = false"
                @class([ 'rounded-lg px-3 py-2.5 text-sm transition hover:bg-slate-50'
                , 'font-semibold text-[#1F4730] bg-emerald-50'=> request()->routeIs('join-our-team'),
                'font-semibold text-slate-700' => ! request()->routeIs('join-our-team'),
                ])>
                Join Our Team
            </a>
        </nav>

        <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4">
            @guest
            <a href="{{ route('login') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">
                Log in
            </a>
            <a href="{{ route('register') }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white">
                Create account
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
            @else
            @can('submit assistance applications')
            <a href="{{ route('financial-assistance-applications.index') }}"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                My aid applications
            </a>
            @endcan
            @can('review assistance applications')
            <a href="{{ route('financial-assistance-applications.review') }}"
                class="rounded-lg px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Review assistance applications
            </a>
            @endcan
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="truncate rounded-lg px-3 py-2 text-sm font-semibold text-slate-700">
                {{ auth()->user()->name ?: auth()->user()->email }}
            </a>
            @if (\Illuminate\Support\Facades\Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">
                    Log out
                </button>
            </form>
            @endif
            @endguest
        </div>
    </div>
</header>