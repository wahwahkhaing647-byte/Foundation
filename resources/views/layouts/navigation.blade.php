<header x-data="{ mobileMenuOpen: false }"
    class="sticky top-0 z-40 border-b border-emerald-950/10 bg-white/90 backdrop-blur-md">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">

        {{-- Brand --}}
        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#1F4730] text-white shadow-xs">
                <x-icon name="layers" class="h-5 w-5" />
            </span>
            <div class="leading-tight">
                <span class="block text-base font-bold tracking-tight text-[#12261B]">
                    Foundation
                </span>
                <span class="hidden text-[11px] font-medium text-slate-500 sm:block">
                    Community &amp; Education Aid
                </span>
            </div>
        </a>

        {{-- Desktop Links --}}
        <nav aria-label="Primary Navigation" class="hidden items-center gap-2 lg:flex">
            <a href="{{ url('/') }}"
                class="{{ request()->is('/') ? 'font-semibold text-[#1F4730]' : 'font-medium text-slate-600 hover:text-[#1F4730]' }} text-sm transition">
                Home
            </a>
            {{-- <a href="{{ url('/#categories') }}"
                class="text-sm font-medium text-slate-600 transition hover:text-[#1F4730]">
                Categories
            </a> --}}
            <a href="{{ url('/#ongoing-projects') }}"
                class="text-sm font-medium text-slate-600 transition hover:text-[#1F4730]">
                Projects
            </a>
            <a href="{{ url('/#how-it-works') }}"
                class="  px-3 py-2 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                How It Works
            </a>
            <a href="{{ url('/#join-our-team') }}"
                class="px-3 py-2 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                Join Our Team
            </a>
            <a href="{{ url('/#about-us') }}"
                class="text-sm font-medium text-slate-600 transition hover:text-[#1F4730]">
                About Us
            </a>



            <a href="{{ url('/#cta-banner') }}"
                class="text-sm font-medium text-slate-600 transition hover:text-[#1F4730]">
                Contact
            </a>
        </nav>

        {{-- Desktop Auth Actions --}}
        <div class="hidden items-center gap-2.5 lg:flex">
            @guest
            <a href="{{ route('register') }}"
                class="inline-flex items-center justify-center rounded-xl px-3.5 py-2 text-sm font-semibold text-[#1F4730] transition hover:bg-emerald-50">
                Register
            </a>

            <a href="{{ route('login') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-[#163423]">
                <x-icon name="user-round" class="h-4 w-4" />
                <span>Login</span>
            </a>
            @else
            <button type="button" aria-label="History" title="History"
                class="inline-flex items-center justify-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-[#1F4730]">
                <x-icon name="clock-3" class="h-4 w-4" />
                <span>History</span>
            </button>

            <button type="button" aria-label="Notifications" title="Notifications"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-700 transition hover:bg-slate-100 hover:text-[#1F4730]">
                <x-icon name="bell" class="h-5 w-5" />
            </button>
            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                class="max-w-36 truncate text-sm font-semibold text-slate-700 transition hover:text-[#1F4730]">
                {{ auth()->user()->name ?: auth()->user()->email }}
            </a>

            @if (\Illuminate\Support\Facades\Route::has('logout'))
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                    Logout
                </button>
            </form>
            @endif
            @endguest
        </div>

        {{-- Mobile Menu Toggle --}}
        <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Toggle navigation menu"
            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-slate-700 transition hover:bg-slate-50 lg:hidden">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round"
                    d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                <path x-show="mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Mobile Dropdown --}}
    <div x-show="mobileMenuOpen" x-transition.opacity
        class="border-t border-slate-200/80 bg-white px-4 pt-3 pb-5 lg:hidden">
        <nav class="flex flex-col space-y-1">
            <a href="{{ url('/') }}" @click="mobileMenuOpen = false"
                class="rounded-lg bg-emerald-50/70 px-3 py-2 text-sm font-semibold text-[#1F4730]">
                Home
            </a>
            <a href="{{ url('/#ongoing-projects') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Projects
            </a>
            <a href="{{ url('/#how-it-works') }}" @click="mobileMenuOpen = false"
                class="rounded-lg bg-emerald-2 px-3 py-2 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-200">
                How It Works
            </a>
            <a href="{{ url('/#join-our-team') }}" @click="mobileMenuOpen = false"
                class="px-3 py-2 text-sm font-semibold text-emerald-950 transition hover:bg-emerald-200">
                Join Our Team
            </a>
            <a href="{{ url('/#categories') }}" @click="mobileMenuOpen = false"
                class="px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                About Us
            </a>
            <a href="{{ url('/#cta-banner') }}" @click="mobileMenuOpen = false"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Contact
            </a>
        </nav>

        <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-4">
            @guest
            <a href="{{ route('login') }}"
                class="inline-flex w-full items-center justify-center rounded-xl bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white">
                Login
            </a>
            <a href="{{ route('register') }}"
                class="inline-flex w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">
                Create an Account
            </a>
            @else
            <div class="flex items-center justify-center gap-2">
                <button type="button" aria-label="History" title="History"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">
                    <x-icon name="clock-3" class="h-4 w-4" />
                    <span>History</span>
                </button>
                <button type="button" aria-label="Notifications" title="Notifications"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700">
                    <x-icon name="bell" class="h-5 w-5" />
                </button>
                <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}"
                    class="max-w-40 truncate text-sm font-semibold text-slate-700 transition hover:text-[#1F4730]">
                    {{ auth()->user()->name ?: auth()->user()->email }}
                </a>
            </div>

            @endguest
        </div>
    </div>
</header>