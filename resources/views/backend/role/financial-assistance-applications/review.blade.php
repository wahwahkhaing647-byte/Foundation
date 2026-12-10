@extends('layouts.app')

@section('title', 'Financial Assistance Review')
@section('description', 'Assess requested funding and applicant circumstances.')

@section('content')
@php($isRoleRoute = request()->routeIs('role.*'))
<div class="space-y-5">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Funding review desk</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Applications awaiting assessment</h2>
            <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500">
                Review each request against the household's stated needs and project details.
            </p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Open cases</p>
            <p class="mt-0.5 text-2xl font-bold tabular-nums text-emerald-950">{{ number_format($applications->total()) }}</p>
        </div>
    </header>

    @if ($applications->isNotEmpty())
        <div class="space-y-4">
            @foreach ($applications as $application)
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                    <div class="grid lg:grid-cols-[12rem_minmax(0,1fr)_auto]">
                        <div class="flex flex-col justify-between gap-5 border-b border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5 lg:border-b-0 lg:border-r">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Funding requested</p>
                                <p class="mt-2 text-2xl font-bold leading-tight tracking-tight text-slate-950">
                                    {{ $currency->format($application->requested_amount) }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-500">Case #{{ $application->getKey() }}</span>
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-900">
                                    Pending
                                </span>
                            </div>
                        </div>

                        <div class="min-w-0 p-5 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Applicant</p>
                                    <h3 class="mt-1 truncate text-lg font-bold text-slate-900">
                                        {{ $application->user?->name ?: $application->user?->email ?: 'Unknown applicant' }}
                                    </h3>
                                    @if ($application->user?->email)
                                        <p class="mt-0.5 truncate text-sm text-slate-500">{{ $application->user->email }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 text-xs text-slate-500">
                                    Submitted {{ $application->created_at?->format('M j, Y') ?? 'date unavailable' }}
                                </p>
                            </div>

                            <dl class="mt-5 grid gap-x-6 gap-y-3 border-y border-slate-100 py-4 sm:grid-cols-3">
                                <div>
                                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Project</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-700">{{ $application->project?->name ?? 'Project unavailable' }}</dd>
                                    @if ($application->project?->project_code)
                                        <dd class="mt-0.5 text-xs text-slate-500">{{ $application->project->project_code }}</dd>
                                    @endif
                                </div>
                                <div>
                                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Household</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-700">
                                        {{ $application->family_member_count }}
                                        {{ (int) $application->family_member_count === 1 ? 'person' : 'people' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Contact phone</dt>
                                    <dd class="mt-1 text-sm font-semibold text-slate-700">{{ $application->contact_phone ?: 'Not provided' }}</dd>
                                </div>
                            </dl>

                            <div class="grid gap-4 pt-4 sm:grid-cols-2">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Reason for request</h4>
                                    <p class="mt-1.5 text-sm leading-6 text-slate-600">
                                        {{ \Illuminate\Support\Str::limit($application->reason, 180) }}
                                    </p>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wide text-slate-500">Current situation</h4>
                                    <p class="mt-1.5 text-sm leading-6 text-slate-600">
                                        {{ \Illuminate\Support\Str::limit($application->current_situation, 180) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/70 p-4 lg:border-l lg:border-t-0 lg:bg-white">
                            <a href="{{ $isRoleRoute
                                ? route('role.financial-assistance-applications.show', ['roleSlug' => request()->route('roleSlug'), 'application' => $application])
                                : route('financial-assistance-applications.show', $application) }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2">
                                Open case
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($applications->hasPages())
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4">
                {{ $applications->links() }}
            </div>
        @endif
    @else
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                <x-icon name="check-circle" class="h-6 w-6" />
            </span>
            <h3 class="mt-4 text-base font-semibold text-slate-900">The review desk is clear</h3>
            <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500">
                There are no pending financial-assistance requests right now. New cases will appear here when applicants submit them.
            </p>
        </section>
    @endif
</div>
@endsection
