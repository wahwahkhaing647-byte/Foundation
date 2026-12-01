<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Account') - {{ config('app.name', 'Foundation') }}</title>

    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>

<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">

    <button type="button"
        class="fixed right-5 top-5 z-50 flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
        <x-icon name="sun" class="h-5 w-5" x-show="dark" />
        <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
    </button>

    <main class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">

        {{-- Brand panel --}}
        <section
            class="relative hidden min-h-screen overflow-hidden bg-emerald-950 px-10 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-16 xl:py-12">

            <div
                class="pointer-events-none absolute -right-32 -top-32 h-[34rem] w-[34rem] rounded-full border border-emerald-400/10">
            </div>
            <div
                class="pointer-events-none absolute -right-16 -top-16 h-[26rem] w-[26rem] rounded-full border border-emerald-400/10">
            </div>
            <div
                class="pointer-events-none absolute -bottom-48 -left-40 h-[34rem] w-[34rem] rounded-full bg-emerald-800/30 blur-3xl">
            </div>

            <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                <span
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-400 text-emerald-950 shadow-lg shadow-emerald-950/20">
                    <x-icon name="heart-handshake" class="h-6 w-6" />
                </span>
                <span>
                    <span class="block text-sm font-bold tracking-wide">
                        {{ config('app.name', 'Foundation') }}
                    </span>
                    <span class="mt-0.5 block text-[10px] font-medium uppercase tracking-[0.2em] text-emerald-300">
                        Building hope together
                    </span>
                </span>
            </a>

            <div class="relative z-10 max-w-xl py-12">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-emerald-400/20 bg-emerald-400/10 px-3 py-1.5 text-xs font-semibold text-emerald-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    A community that cares
                </span>

                <h1 class="mt-7 text-4xl font-bold leading-[1.15] tracking-tight xl:text-5xl">
                    Together, we can make
                    <span class="text-emerald-300">a meaningful difference.</span>
                </h1>

                <p class="mt-6 max-w-md text-base leading-8 text-emerald-100/70">
                    Supporting communities through transparent donations,
                    meaningful projects, and trusted assistance.
                </p>

                <div class="mt-10 grid max-w-md grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-4 backdrop-blur">
                        <x-icon name="shield-check" class="h-6 w-6 text-emerald-300" />
                        <p class="mt-3 text-sm font-semibold">Trusted support</p>
                        <p class="mt-1 text-xs leading-5 text-emerald-100/60">Responsible assistance management</p>
                    </div>

                    <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-4 backdrop-blur">
                        <x-icon name="hand-heart" class="h-6 w-6 text-emerald-300" />
                        <p class="mt-3 text-sm font-semibold">Real impact</p>
                        <p class="mt-1 text-xs leading-5 text-emerald-100/60">Helping people and communities</p>
                    </div>
                </div>
            </div>

            <div
                class="relative z-10 flex items-center justify-between border-t border-white/10 pt-6 text-xs text-emerald-100/50">
                <span>© {{ date('Y') }} {{ config('app.name', 'Foundation') }}</span>
                <span>Care · Trust · Transparency</span>
            </div>
        </section>

        {{-- Form panel --}}
        <section class="flex min-h-screen flex-col items-center justify-center px-5 py-12 sm:px-8 lg:px-12">

            <a href="{{ route('home') }}" class="mb-9 inline-flex items-center gap-2.5 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-700 text-white">
                    <x-icon name="heart-handshake" class="h-5 w-5" />
                </span>
                <span class="text-sm font-bold text-slate-900">
                    {{ config('app.name', 'Foundation') }}
                </span>
            </a>

            <div class="w-full max-w-[27rem]">
                {{ $slot }}
            </div>

            <p class="mt-9 text-center text-xs text-slate-400">
                Secure and trusted access to {{ config('app.name', 'Foundation') }}
            </p>
        </section>
    </main>

    {{-- Existing reCAPTCHA functionality --}}
    @if (config('services.recaptcha.site_key'))
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>

    <script>
        document.addEventListener('submit', async function (event) {
                const form = event.target.closest('form[data-recaptcha-action]');
                if (!form) return;

                event.preventDefault();

                const button = form.querySelector('[type="submit"]');

                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await grecaptcha.execute(
                        '{{ config('services.recaptcha.site_key') }}',
                        { action: form.dataset.recaptchaAction }
                    );

                    const input = form.querySelector('[name="recaptcha_token"]');

                    if (input) input.value = token;

                    form.submit();
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }

                    alert('Security verification could not start. Please try again.');
                }
            }, true);
    </script>
    @endif

</body>

</html>