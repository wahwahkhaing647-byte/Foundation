@extends('layouts.public')

@section('title', 'My Role Applications')
@section('description', 'Review the status and details of your role applications.')

@section('content')
    @php
        $downloadRoute = 'role-applications.documents.download';
    @endphp

    <section class="bg-[#f5f8f6] py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-800">Your account</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">My role applications</h1>
                    <p class="mt-2 text-sm text-slate-600">Track your role requests and review updates.</p>
                </div>
                <a href="{{ route('role-applications.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Apply for another role
                </a>
            </header>

            @if (session('success'))
                <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    {{ session('success') }}
                </div>
            @endif

            <div class="space-y-5">
                @forelse ($applications as $application)
                    @php
                        $statusKey = $application->status?->key;
                        $statusLabel = $application->status?->label
                            ?? $application->status?->value
                            ?? 'Unknown status';
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    {{ \Illuminate\Support\Str::headline($application->requestedRole?->name ?? 'Role') }}
                                </h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    Application #{{ $application->getKey() }}
                                    @if ($application->created_at)
                                        · Submitted {{ $application->created_at->format('M j, Y') }}
                                    @endif
                                </p>
                            </div>
                            <span @class([
                                'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-900' => $statusKey === 'approved',
                                'bg-rose-100 text-rose-900' => $statusKey === 'rejected',
                                'bg-amber-100 text-amber-900' => $statusKey === 'pending',
                                'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['approved', 'rejected', 'pending'], true),
                            ])>
                                {{ $statusLabel }}
                            </span>
                        </div>

                        <div class="mt-5 grid gap-5 border-t border-slate-100 pt-5 md:grid-cols-2">
                            <x-role-applications.application-details
                                :application="$application"
                                :download-route="$downloadRoute"
                            />
                        </div>

                        @if ($application->review_note)
                            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                                <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Review note</h3>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">
                                    {{ $application->review_note }}
                                </p>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <h2 class="text-base font-semibold text-slate-900">No applications yet</h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Your role applications and their review status will appear here.
                        </p>
                        <a href="{{ route('role-applications.create') }}" class="btn-primary mt-5">
                            Apply for a role
                        </a>
                    </div>
                @endforelse
            </div>

            @if ($applications->hasPages())
                <div class="mt-6">{{ $applications->links() }}</div>
            @endif
        </div>
    </section>
@endsection
