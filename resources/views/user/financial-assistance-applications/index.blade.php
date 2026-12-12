@extends('layouts.public')

@section('title', 'My Assistance Applications')
@section('description', 'Track your financial-assistance requests and their review status.')

@section('content')
<section class="bg-[#f5f8f6] py-8 sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Your support journey</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">My applications</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">
                    Keep track of your requests, review decisions, and messages from the assistance team.
                </p>
            </div>
            <a href="{{ route('public.projects.index') }}"
                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#1F4730] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163923] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                Explore projects
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </header>

        <div class="mt-7 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-white px-5 py-4 shadow-sm shadow-slate-900/[0.02]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Applications submitted</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($applications->total()) }}</p>
            </div>
            <p class="max-w-md text-sm leading-6 text-slate-500">
                Select an application to review its status, supporting documents, and any reviewer notes.
            </p>
        </div>

        @if ($applications->isNotEmpty())
            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] table-fixed text-left">
                        <caption class="sr-only">Your financial assistance applications</caption>
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="w-[34%] px-5 py-3 sm:px-6">Application</th>
                                <th scope="col" class="w-[17%] px-4 py-3">Status</th>
                                <th scope="col" class="w-[19%] px-4 py-3">Requested amount</th>
                                <th scope="col" class="w-[16%] px-4 py-3">Submitted</th>
                                <th scope="col" class="w-[14%] px-5 py-3 text-right sm:px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($applications as $application)
                                <tr class="transition hover:bg-emerald-50/40">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Application #{{ $application->getKey() }}</p>
                                        <p class="mt-1 truncate font-semibold text-slate-900">{{ $application->project?->name ?? 'Project unavailable' }}</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span @class([
                                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                                            'bg-amber-100 text-amber-900' => $application->status?->key === 'pending',
                                            'bg-emerald-100 text-emerald-900' => $application->status?->key === 'approved',
                                            'bg-rose-100 text-rose-900' => $application->status?->key === 'rejected',
                                            'bg-slate-100 text-slate-700' => ! in_array($application->status?->key, ['pending', 'approved', 'rejected'], true),
                                        ])>{{ $application->status?->label ?? 'Unknown status' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-sm font-semibold text-slate-900">{{ $currency->format($application->requested_amount) }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">{{ $application->created_at?->format('M j, Y') ?? 'Date unavailable' }}</td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <a href="{{ route('financial-assistance-applications.show', $application) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#1F4730] hover:text-emerald-800">
                                            View <x-icon name="arrow-right" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($applications->hasPages())
                <div class="mt-6 rounded-xl border border-slate-200 bg-white px-5 py-4">
                    {{ $applications->links() }}
                </div>
            @endif
        @else
            <section class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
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
