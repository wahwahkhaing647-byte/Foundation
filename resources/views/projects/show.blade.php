@extends('layouts.public')

@section('title', $project->name)

@section('content')
@php
$donationsOpen = $project->donationAvailability?->key === 'active';
$today = today();
$applicationsOpen = $project->applicationAvailability?->key === 'active'
&& $project->applicationAvailability?->is_active
&& $project->applicationAvailability?->category?->is_active
&& (! $project->application_start_date || ! $today->lt($project->application_start_date))
&& (! $project->application_deadline || ! $today->gt($project->application_deadline));
$canSubmitAssistanceApplication = auth()->user()?->can('submit assistance applications') ?? false;
$applyUrl = auth()->guest()
? route('financial-assistance-applications.create', ['project' => $project])
: ($canSubmitAssistanceApplication
? route('financial-assistance-applications.create', ['project' => $project])
: null);
@endphp
<section class="bg-[#f5f8f6] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <a href="{{ route('public.projects.index') }}"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-emerald-900">
            <x-icon name="arrow-left" class="h-4 w-4" />
            All projects
        </a>

        <article class="mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            @if ($project->media->isNotEmpty())
            <img src="{{ route('public.projects.cover', ['id' => $project->id]) }}"
                alt="Cover image for {{ $project->name }}" class="max-h-[32rem] w-full bg-emerald-50 object-cover">
            @else
            <div class="flex aspect-[16/7] items-center justify-center bg-gradient-to-br from-emerald-100 via-emerald-50 to-teal-100 text-emerald-800"
                aria-hidden="true">
                <x-icon name="layers" class="h-16 w-16 opacity-60" />
            </div>
            @endif

            <div class="p-6 sm:p-10">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-900">
                        {{ $project->category?->name }}
                    </span>
                    <span class="rounded-full bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">
                        {{ $project->status?->label ?? $project->status?->value ?? 'Active' }}
                    </span>
                </div>

                <h1 class="mt-5 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                    {{ $project->name }}
                </h1>
                <p class="mt-5 whitespace-pre-line text-base leading-7 text-slate-700">
                    {{ $project->description ?: 'More information about this project will be available soon.' }}
                </p>

                <dl class="mt-8 grid gap-4 border-t border-slate-200 pt-7 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Project code</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $project->project_code }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Target fund</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{
                            $currency->format($project->target_fund_amount) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Project dates</dt>
                        <dd class="mt-1 text-sm text-slate-700">
                            {{ $project->start_date?->format('M j, Y') ?? 'Not set' }}
                            <span class="text-slate-400">to</span>
                            {{ $project->end_date?->format('M j, Y') ?? 'Not set' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Donations</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-700">
                            {{ $donationsOpen ? 'Open' : 'Closed' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Applications</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-700">
                            {{ $applicationsOpen ? 'Open' : 'Closed' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Application window</dt>
                        <dd class="mt-1 text-sm text-slate-700">
                            {{ $project->application_start_date?->format('M j, Y') ?? 'Not set' }}
                            <span class="text-slate-400">to</span>
                            {{ $project->application_deadline?->format('M j, Y') ?? 'Not set' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-8 flex flex-wrap gap-3 border-t border-slate-200 pt-6">
                    <button type="button" disabled
                        title="{{ $donationsOpen ? 'Donation checkout is not configured' : 'Donations are closed' }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-emerald-800 px-5 py-3 text-sm font-semibold text-emerald-900 opacity-60">
                        Donate
                    </button>
                    @if ($applicationsOpen && $applyUrl)
                    <a href="{{ $applyUrl }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Apply
                    </a>
                    @else
                    <button type="button" disabled
                        title="{{ $applicationsOpen ? 'Sign in with an account that can submit assistance applications' : 'Applications are closed' }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-900 px-5 py-3 text-sm font-semibold text-white opacity-50">
                        Apply
                    </button>
                    @endif
                </div>
            </div>
        </article>
    </div>
</section>
@endsection