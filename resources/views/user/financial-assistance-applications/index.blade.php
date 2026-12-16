@extends(request()->routeIs('role.*') ? 'layouts.app' : 'layouts.public')

@section('title', 'My Assistance Applications')
@section('description', 'Track your financial-assistance requests and their review status.')

@section('content')
@php
    $workspaceHistory = request()->routeIs('role.*');
@endphp
<section class="bg-[#f5f8f6] {{ $workspaceHistory ? 'py-2 sm:py-3' : 'py-8 sm:py-12' }}">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <header class="mb-6 flex flex-col gap-5 rounded-2xl border border-slate-200/80 bg-white px-5 py-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:px-7 sm:py-6">
            <div class="flex min-w-0 items-start gap-4">
                <span class="hidden h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 sm:flex">
                    <x-icon name="file-text" class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Personal records</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">My aid applications</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                        Review your assistance requests, current status, and submission details.
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-3 sm:justify-end">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Applications submitted</p>
                    <p class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">{{ number_format($applications->total()) }}</p>
                </div>
                @unless ($workspaceHistory)
                    <a href="{{ route('public.projects.index') }}"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        Explore projects
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                @endunless
            </div>
        </header>

        @if ($applications->isNotEmpty())
            <section aria-labelledby="application-history-heading">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 id="application-history-heading" class="text-lg font-bold tracking-tight text-slate-900">Application history</h2>
                        <p class="mt-1 text-sm text-slate-600">Your requests and their latest review status.</p>
                    </div>
                    <p class="text-xs font-medium text-slate-500">
                        Showing {{ $applications->firstItem() }}–{{ $applications->lastItem() }} of {{ number_format($applications->total()) }}
                    </p>
                </div>

                <div class="space-y-3">
                    @foreach ($applications as $application)
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-4">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-500 ring-1 ring-slate-200">
                                        <x-icon name="file-text" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500">
                                            Application #{{ $application->getKey() }}
                                        </p>
                                        <h3 class="mt-1 truncate text-base font-semibold text-slate-900">
                                            {{ $application->project?->name ?? 'Project unavailable' }}
                                        </h3>
                                    </div>
                                </div>
                                <span @class([
                                    'inline-flex w-fit shrink-0 items-center rounded-full px-3 py-1.5 text-xs font-semibold',
                                    'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200' => $application->status?->key === 'pending',
                                    'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-200' => $application->status?->key === 'approved',
                                    'bg-rose-50 text-rose-800 ring-1 ring-inset ring-rose-200' => $application->status?->key === 'rejected',
                                    'bg-slate-50 text-slate-700 ring-1 ring-inset ring-slate-200' => ! in_array($application->status?->key, ['pending', 'approved', 'rejected'], true),
                                ])>{{ $application->status?->label ?? 'Unknown status' }}</span>
                            </div>

                            <div class="mt-5 grid grid-cols-2 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Requested amount</p>
                                    <p class="mt-1 text-sm font-semibold tabular-nums text-slate-900">{{ $currency->format($application->requested_amount) }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Submitted</p>
                                    <p class="mt-1 text-sm font-medium text-slate-700">{{ $application->created_at?->format('M j, Y') ?? 'Date unavailable' }}</p>
                                </div>
                                @unless ($workspaceHistory)
                                    <div class="col-span-2 flex items-center sm:col-span-1 sm:justify-end">
                                        <a href="{{ route('financial-assistance-applications.show', $application) }}"
                                            class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-emerald-800 transition hover:text-emerald-950">
                                            View details <x-icon name="arrow-right" class="h-4 w-4" />
                                        </a>
                                    </div>
                                @endunless
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($applications->hasPages())
                    <div class="mt-5 rounded-2xl border border-slate-200 bg-white px-5 py-4">
                        {{ $applications->links() }}
                    </div>
                @endif
            </section>
        @elseif (! $workspaceHistory)
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-800">
                    <x-icon name="file-text" class="h-6 w-6" />
                </span>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">No applications yet</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-600">
                    When you request assistance for a project, you can follow its progress here.
                </p>
                <a href="{{ route('public.projects.index') }}" class="btn-primary mt-5">Browse available projects</a>
            </section>
        @endif
    </div>
</section>
@endsection
