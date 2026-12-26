@extends('layouts.public')
@section('title', $data->name)

@inject('fundTotals', 'App\Services\ProjectFundTotals')
@inject('currency', 'App\Services\CurrencyService')

@section('content')
@php
$summary = $fundTotals->summary($data);
$targetReached = $summary['target_reached'];
$donationsOpen = $data->isDonationOpen() && ! $targetReached;
$applicationsOpen = $data->isApplicationOpen()
    && $fundTotals->availableBalanceCents($data) > 0;
$canSubmitAssistanceApplication = auth()->user()?->can('submit assistance applications') ?? false;
$projectImages = $data->media->filter(
    fn ($media) => in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
);
$carouselImages = $projectImages
    ->map(function ($image) use ($data) {
        $src = $image->inlineDataUri();

        if (! $src) {
            return null;
        }

        return [
            'src' => $src,
            'alt' => 'Project photo for ' . $data->name,
        ];
    })
    ->filter()
    ->values();
$applyUrl = auth()->guest()
? route('financial-assistance-applications.create', ['project' => $data])
: ($canSubmitAssistanceApplication
? route('financial-assistance-applications.create', ['project' => $data])
: null);
@endphp

<section class="bg-[#F4F8F5] py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav class="mb-6 flex items-center justify-between gap-4" aria-label="Project breadcrumb">
            <a href="{{ route('public.projects.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-700 shadow-sm transition hover:border-emerald-200 hover:text-emerald-800">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to All Projects
            </a>
            <div class="hidden items-center gap-2 text-sm sm:flex">
                <span class="text-slate-500">Projects</span>
                <span class="text-slate-300">›</span>
                <span class="font-semibold text-slate-700">{{ $data->category?->name ?? 'Community Support' }}</span>
                <span class="text-slate-300">›</span>
                <span class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-xs font-bold text-slate-600">{{ $data->project_code }}</span>
            </div>
        </nav>

        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="grid lg:grid-cols-2">
                <div
                    x-data="{
                        images: @js($carouselImages),
                        activeIndex: 0,
                        previous() {
                            this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length;
                        },
                        next() {
                            this.activeIndex = (this.activeIndex + 1) % this.images.length;
                        }
                    }"
                    class="overflow-hidden"
                    role="region"
                    aria-label="Project photos">
                    <div class="relative min-h-[340px] overflow-hidden lg:min-h-[390px]">
                    @if ($carouselImages->isNotEmpty())
                        <img
                            :src="images[activeIndex].src"
                            :alt="images[activeIndex].alt"
                            class="absolute inset-0 h-full w-full object-cover">

                        @if ($carouselImages->count() > 1)
                            <button
                                type="button"
                                aria-label="Previous project photo"
                                @click="previous()"
                                class="absolute left-4 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                <x-icon name="arrow-left" class="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                aria-label="Next project photo"
                                @click="next()"
                                class="absolute right-4 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-slate-800 shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </button>
                            <span
                                aria-live="polite"
                                class="absolute bottom-5 left-1/2 -translate-x-1/2 rounded-full bg-black/60 px-3 py-1.5 text-xs font-semibold text-white"
                                x-text="(activeIndex + 1) + ' / ' + images.length">{{ '1 / ' . $carouselImages->count() }}</span>
                        @endif
                    @else
                        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-[#dceadf] via-[#eef4ef] to-[#bfd8c8] text-emerald-800">
                            <x-icon name="layers" class="h-20 w-20 opacity-50" />
                        </div>
                    @endif

                        <div class="absolute left-5 top-5 flex items-center gap-2">
                            <span class="rounded-full bg-white/95 px-3.5 py-1.5 text-xs font-bold text-slate-800 shadow-sm">
                                {{ $data->category?->name ?? 'Community Support' }}
                            </span>
                            <span class="rounded-full bg-emerald-700 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm">
                                <span class="mr-1.5 inline-block h-2 w-2 rounded-full bg-emerald-200"></span>{{ $donationsOpen ? 'Active' : 'Closed' }}
                            </span>
                        </div>
                    </div>

                    @if ($carouselImages->count() > 1)
                        <div class="grid grid-cols-3 gap-2 p-3 sm:grid-cols-4" aria-label="Choose a project photo">
                            <template x-for="(image, index) in images" :key="index">
                                <figure class="min-w-0">
                                    <button
                                        type="button"
                                        :aria-label="'Show project photo ' + (index + 1)"
                                        :aria-pressed="activeIndex === index"
                                        @click="activeIndex = index"
                                        :class="activeIndex === index ? 'ring-2 ring-emerald-600' : 'ring-1 ring-slate-200'"
                                        class="block w-full overflow-hidden rounded-lg ring-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                                        <img
                                            :src="image.src"
                                            :alt="image.alt"
                                            class="h-20 w-full object-cover sm:h-24">
                                    </button>
                                </figure>
                            </template>
                        </div>
                    @endif
                </div>

                <div class="flex min-w-0 flex-col justify-center px-6 py-8 sm:px-10 lg:px-12">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.12em] text-emerald-700">
                        <x-icon name="house" class="h-4 w-4" />
                        Shelter &amp; Safety Grant
                    </div>
                    <h1 class="mt-4 max-w-xl text-3xl font-extrabold leading-[1.08] tracking-tight text-slate-950 sm:text-[40px]">
                        {{ $data->name }}
                    </h1>
                    <p class="mt-5 max-w-xl text-[15px] leading-7 text-slate-600">
                        {{ $data->description ?: 'Helping families rebuild safe homes after storms and other emergencies, with priority given to households with children and older adults.' }}
                    </p>

                    <div class="mt-7">
                        <div class="flex items-end justify-between gap-4 text-xs">
                            <span class="font-bold text-slate-600">Current Funding Progress</span>
                            <span class="font-extrabold text-emerald-700">{{ number_format($summary['progress'], 1) }}% Funded</span>
                        </div>
                        <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $summary['progress'] }}%"></div>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                            <span>Raised: <strong class="text-slate-900">{{ $currency->format($summary['income']) }}</strong></span>
                            <span>Goal: <strong class="text-slate-900">{{ $currency->format($summary['goal']) }}</strong></span>
                        </div>
                    </div>

                    <div class="mt-7 grid grid-cols-2 gap-3">
                        <x-donations.form
                            :project="$data"
                            :target-reached="$targetReached"
                            class="inline-flex min-h-12 items-center justify-center rounded-xl bg-[#176b67] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#125d59]"
                        >
                            <x-icon name="heart" class="mr-2 h-4 w-4" />
                            Donate Now
                        </x-donations.form>
                        @if ($applicationsOpen && $applyUrl)
                            <a href="{{ $applyUrl }}"
                                class="inline-flex min-h-12 items-center justify-center rounded-xl border border-emerald-100 bg-emerald-50 px-5 py-3 text-sm font-extrabold text-slate-800 transition hover:bg-emerald-100">
                                <x-icon name="file-text" class="mr-2 h-4 w-4" />
                                Apply for Assistance
                            </a>
                        @else
                            <button type="button" disabled
                                class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-5 py-3 text-sm font-bold text-slate-400">
                                <x-icon name="file-text" class="mr-2 h-4 w-4" />
                                Apply for Assistance
                            </button>
                        @endif
                    </div>
                    <p class="mt-4 text-center text-[11px] text-slate-400">
                        100% of verified donations are tracked transparently in the Project Fund ledger below.
                    </p>
                </div>
            </div>

            <dl class="grid gap-3 border-t border-slate-200 bg-[#f5f8f6] px-0 py-5"
                style="grid-template-columns: repeat(5, minmax(0, 1fr));">
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-slate-400"><x-icon name="file-text" class="h-5 w-5" /></span>
                        <div><dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Project Code</dt><dd class="mt-2 text-sm font-extrabold text-slate-800">{{ $data->project_code }}</dd></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-emerald-700"><x-icon name="clock-3" class="h-5 w-5" /></span>
                        <div><dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Project Dates</dt><dd class="mt-2 text-sm font-extrabold leading-5 text-slate-800">{{ $data->start_date?->format('M j, Y') ?? '—' }} – {{ $data->end_date?->format('M j, Y') ?? '—' }}</dd></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-emerald-700"><x-icon name="clock-3" class="h-5 w-5" /></span>
                        <div><dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Donations</dt><dd class="mt-2 text-sm font-extrabold text-emerald-700"><span class="mr-1.5 inline-block h-2 w-2 rounded-full bg-emerald-500"></span>{{ $donationsOpen ? 'Open' : 'Closed' }}</dd></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-emerald-700"><x-icon name="check-circle" class="h-5 w-5" /></span>
                        <div><dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Applications</dt><dd class="mt-2 text-sm font-extrabold text-emerald-700"><span class="mr-1.5 inline-block h-2 w-2 rounded-full bg-emerald-500"></span>{{ $applicationsOpen ? 'Open' : 'Closed' }}</dd></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 text-amber-500"><x-icon name="clock-3" class="h-5 w-5" /></span>
                        <div><dt class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Application Window</dt><dd class="mt-2 text-sm font-extrabold leading-5 text-slate-800">{{ $data->application_start_date?->format('M j, Y') ?? '—' }} – {{ $data->application_deadline?->format('M j, Y') ?? '—' }}</dd></div>
                    </div>
                </div>
            </dl>
        </article>

        <div class="mt-6">
                <section class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-extrabold text-slate-950">Project Fund</h2>
                            <p class="mt-2 max-w-lg text-sm leading-6 text-slate-500">Assistance reduces the fund balance when the administrator marks it as paid. Approved amounts awaiting payment are reserved.</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700">{{ number_format($summary['progress'], 1) }}% of goal funded</span>
                    </div>
                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ $summary['progress'] }}%"></div>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Verified Income: <strong class="text-slate-800">{{ $currency->format($summary['income']) }}</strong></span>
                        <span class="text-slate-500">Target Goal: <strong class="text-slate-800">{{ $currency->format($summary['goal']) }}</strong></span>
                    </div>

                    <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-5 shadow-sm">
                            <dt class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-emerald-700">Fundraising Goal</dt>
                            <dd class="mt-2 text-xl font-extrabold text-slate-950">{{ $currency->format($summary['goal']) }}</dd>
                            <p class="mt-1 text-xs text-slate-500">Project target, not the available balance</p>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-sky-50 px-5 py-5 shadow-sm">
                            <dt class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-sky-700">Verified Donation Income</dt>
                            <dd class="mt-2 text-xl font-extrabold text-slate-950">{{ $currency->format($summary['income']) }}</dd>
                            <p class="mt-1 text-xs text-slate-500">Confirmed donation contributions</p>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-5 shadow-sm">
                            <dt class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-amber-700">Assistance Paid</dt>
                            <dd class="mt-2 text-xl font-extrabold text-slate-950">{{ $currency->format($summary['paid_assistance']) }}</dd>
                            <p class="mt-1 text-xs text-slate-500">Deducted when payment is marked paid</p>
                        </div>
                        <div class="rounded-xl border border-violet-200 bg-violet-50 px-5 py-5 shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[10px] font-extrabold uppercase tracking-[0.12em] text-violet-700">Available for Approval</dt>
                                <span class="rounded-full bg-violet-100 px-2 py-1 text-[10px] font-bold text-violet-700">Ready</span>
                            </div>
                            <dd class="mt-2 text-xl font-extrabold text-slate-950">{{ $currency->format($summary['available_balance']) }}</dd>
                            <p class="mt-1 text-xs text-slate-500">Donations received less all approved assistance</p>
                        </div>
                    </dl>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">
                        <p class="flex items-center gap-2 text-xs text-slate-500"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Real-time ledger synced with Foundation treasury approvals.</p>
                        <x-donations.form :project="$data" :target-reached="$targetReached" class="inline-flex h-11 items-center gap-2 rounded-xl border border-emerald-700 bg-emerald-700 px-4 text-sm font-extrabold text-white transition hover:bg-emerald-800">
                            Contribute to This Fund
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </x-donations.form>
                    </div>
                </section>
            </div>
        </div>
    </div>
</section>
@endsection
