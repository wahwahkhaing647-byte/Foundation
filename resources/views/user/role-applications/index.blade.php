@extends('layouts.public')

@section('title', 'My Role Applications')
@section('description', 'Review the status and details of your role applications.')

@section('content')
    <section class="relative isolate overflow-hidden bg-gradient-to-r from-[#e7f6ec] via-[#ddf2e7] to-[#cdebdc]">
        <svg class="pointer-events-none absolute -right-8 -top-20 h-64 w-[34rem] text-emerald-700/10 sm:right-8 sm:h-80"
            viewBox="0 0 540 320" fill="none" aria-hidden="true">
            <path d="M288 328c17-85 30-164 18-249m0 137c-57-32-82-78-84-125 52 8 89 47 84 125Zm5-61c58-19 91-58 105-105-53-5-98 23-105 105Zm-13 132c-47-5-79-29-99-66 42-11 82 6 99 66Zm17-14c47-5 79-29 99-66-42-11-82 6-99 66Z"
                fill="currentColor" />
            <path d="M398 321c-6-44-13-83-33-119m1 70c-36-14-58-39-69-69 35 0 63 21 69 69Zm-4-39c34-16 51-42 57-74-35 3-60 25-57 74Z"
                fill="currentColor" />
        </svg>

        <div class="relative mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-5 px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#08723d] text-white shadow-sm sm:h-16 sm:w-16">
                    <x-icon name="file-text" class="h-7 w-7" />
                </span>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-[#102d23] sm:text-3xl">My Role Applications</h1>
                    <p class="mt-1 text-sm text-[#33483d] sm:text-base">Track your role requests and review updates.</p>
                </div>
            </div>
            <a href="{{ route('role-applications.create') }}"
                class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#08723d] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                <x-icon name="plus" class="h-4 w-4" />
                Apply for Another Role
            </a>
        </div>
    </section>

    <section class="min-h-[calc(100vh-10rem)] bg-[#F4F8F5] py-5 sm:py-7">
        <div class="mx-auto max-w-7xl space-y-3 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div x-data="{ visible: true }" x-show="visible" role="status"
                    class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-emerald-900 shadow-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                        <x-icon name="check" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-bold">Application Submitted Successfully!</h2>
                        <p class="mt-0.5 text-sm text-emerald-900/80">Your role application has been submitted and is waiting for administrator review.</p>
                    </div>
                    <button type="button" aria-label="Dismiss success message" @click="visible = false"
                        class="rounded-md p-1 text-emerald-800 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @forelse ($applications as $application)
                @php
                    $statusKey = $application->status?->key;
                    $statusLabel = $application->status?->label
                        ?? $application->status?->value
                        ?? 'Unknown status';
                    $isPending = $statusKey === 'pending';
                    $isApproved = $statusKey === 'approved';
                    $isRejected = $statusKey === 'rejected';
                    $isDecided = $isApproved || $isRejected;
                @endphp

                <article class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-[0_8px_24px_rgba(16,54,38,0.08)] sm:p-5 lg:p-6">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d] sm:h-14 sm:w-14">
                                <x-icon name="file-text" class="h-6 w-6" />
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate text-lg font-bold text-[#102d23] sm:text-xl">
                                    {{ \Illuminate\Support\Str::headline($application->requestedRole?->name ?? 'Role') }}
                                </h2>
                                <p class="mt-0.5 text-sm text-slate-500">
                                    Application #{{ $application->getKey() }}
                                    @if ($application->created_at)
                                        <span aria-hidden="true">·</span> Submitted {{ $application->created_at->format('M j, Y') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <span @class([
                            'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold',
                            'bg-amber-100 text-amber-900' => $isPending,
                            'bg-emerald-100 text-emerald-900' => $isApproved,
                            'bg-rose-100 text-rose-900' => $isRejected,
                            'bg-slate-100 text-slate-700' => ! in_array($statusKey, ['approved', 'rejected', 'pending'], true),
                        ])>
                            @if ($isPending)
                                <x-icon name="clock-3" class="h-4 w-4" />
                            @elseif ($isApproved)
                                <x-icon name="check-circle" class="h-4 w-4" />
                            @endif
                            {{ $statusLabel }}
                        </span>
                    </header>

                    <div class="relative mt-6 px-2 sm:px-6" aria-label="Application progress">
                        <div class="absolute left-[16.7%] right-[16.7%] top-4 h-0.5 bg-slate-200">
                            <span @class([
                                'block h-full bg-emerald-600 transition-all',
                                'w-1/2' => $isPending,
                                'w-full' => $isDecided,
                            ])></span>
                        </div>
                        <ol class="relative grid grid-cols-3 gap-1">
                            <li class="flex flex-col items-center text-center">
                                <span class="z-10 flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-white ring-4 ring-white">
                                    <x-icon name="check" class="h-4 w-4" />
                                </span>
                                <span class="mt-2 text-xs font-bold text-slate-800 sm:text-sm">Application Submitted</span>
                                <span class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">{{ $application->created_at?->format('M j, Y') }}</span>
                            </li>
                            <li class="flex flex-col items-center text-center">
                                <span @class([
                                    'z-10 flex h-8 w-8 items-center justify-center rounded-full ring-4 ring-white',
                                    'bg-emerald-600 text-white' => $isDecided,
                                    'border-2 border-emerald-600 bg-white text-emerald-700' => $isPending,
                                    'bg-slate-300 text-white' => ! $isPending && ! $isDecided,
                                ])>
                                    @if ($isDecided)
                                        <x-icon name="check" class="h-4 w-4" />
                                    @else
                                        <x-icon name="clock-3" class="h-4 w-4" />
                                    @endif
                                </span>
                                <span class="mt-2 text-xs font-bold text-slate-800 sm:text-sm">Under Review</span>
                                <span class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">{{ $isPending ? 'In Progress' : 'Review complete' }}</span>
                            </li>
                            <li class="flex flex-col items-center text-center">
                                <span @class([
                                    'z-10 flex h-8 w-8 items-center justify-center rounded-full ring-4 ring-white',
                                    'bg-emerald-600 text-white' => $isApproved,
                                    'bg-rose-600 text-white' => $isRejected,
                                    'bg-slate-300 text-white' => ! $isDecided,
                                ])>
                                    @if ($isApproved)
                                        <x-icon name="check" class="h-4 w-4" />
                                    @elseif ($isRejected)
                                        <x-icon name="x" class="h-4 w-4" />
                                    @else
                                        <x-icon name="check" class="h-4 w-4" />
                                    @endif
                                </span>
                                <span class="mt-2 text-xs font-bold text-slate-800 sm:text-sm">Decision</span>
                                <span class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">
                                    @if ($isApproved)
                                        Approved{{ $application->reviewed_at ? ' · '.$application->reviewed_at->format('M j, Y') : '' }}
                                    @elseif ($isRejected)
                                        Rejected{{ $application->reviewed_at ? ' · '.$application->reviewed_at->format('M j, Y') : '' }}
                                    @else
                                        Will be updated soon
                                    @endif
                                </span>
                            </li>
                        </ol>
                    </div>

                    <div class="mt-5 grid gap-3 lg:grid-cols-2">
                        <div class="space-y-3">
                            <section class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d]">
                                        <x-icon name="activity" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-[#17623b]">Reason for Applying</h3>
                                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->request_reason }}</p>
                                    </div>
                                </div>
                            </section>

                            @if ($application->detail?->experience_summary)
                                <section class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d]">
                                            <x-icon name="shield" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-bold text-[#17623b]">Relevant Experience</h3>
                                            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->detail->experience_summary }}</p>
                                        </div>
                                    </div>
                                </section>
                            @endif
                        </div>

                        <div class="space-y-3">
                            @if ($application->detail)
                                @php
                                    $background = [
                                        'Organization' => $application->detail->organization_name,
                                        'Job Title' => $application->detail->job_title,
                                        'Experience' => $application->detail->years_of_experience !== null
                                            ? $application->detail->years_of_experience.($application->detail->years_of_experience === 1 ? ' year' : ' years')
                                            : null,
                                        'Education' => $application->detail->education,
                                    ];
                                @endphp
                                <section class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d]">
                                            <x-icon name="user-round" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-sm font-bold text-[#17623b]">Professional Background</h3>
                                            <dl class="mt-1.5 space-y-1 text-sm text-slate-700">
                                                @foreach ($background as $label => $value)
                                                    @if (filled($value))
                                                        <div class="grid grid-cols-[7rem_1fr] gap-2">
                                                            <dt>{{ $label }}</dt>
                                                            <dd class="min-w-0 break-words">{{ $value }}</dd>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </dl>
                                        </div>
                                    </div>
                                </section>
                            @endif

                            @if ($application->media->isNotEmpty())
                                <section class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                                    <div class="mb-2 flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d]">
                                            <x-icon name="file-text" class="h-4 w-4" />
                                        </span>
                                        <h3 class="text-sm font-bold text-[#17623b]">Supporting Documents</h3>
                                    </div>
                                    <ul class="space-y-2">
                                        @foreach ($application->media as $media)
                                            @php
                                                $downloadParameters = [
                                                    'roleRequestApplication' => $application,
                                                    'document' => $media,
                                                ];
                                                $fileExtension = strtoupper(pathinfo($media->original_filename ?? '', PATHINFO_EXTENSION) ?: 'FILE');
                                                $fileSize = $media->size
                                                    ? ($media->size >= 1048576
                                                        ? number_format($media->size / 1048576, 1).' MB'
                                                        : max(1, (int) round($media->size / 1024)).' KB')
                                                    : null;
                                            @endphp
                                            <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 bg-white p-2.5">
                                                <div class="flex min-w-0 items-center gap-2.5">
                                                    <span class="flex h-9 w-8 shrink-0 items-center justify-center rounded-md bg-rose-50 text-[9px] font-extrabold text-rose-600">
                                                        {{ $fileExtension }}
                                                    </span>
                                                    <span class="min-w-0">
                                                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $media->original_filename }}</span>
                                                        @if ($fileSize)
                                                            <span class="block text-xs text-slate-500">{{ $fileSize }}</span>
                                                        @endif
                                                    </span>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-2">
                                                    <a href="{{ route('role-applications.documents.view', $downloadParameters) }}"
                                                        target="_blank" rel="noopener"
                                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-emerald-700 px-3 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                                                        <x-icon name="eye" class="h-4 w-4" />
                                                        View
                                                    </a>
                                                    <a href="{{ route('role-applications.documents.download', $downloadParameters) }}"
                                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-[#08723d] px-3 text-xs font-semibold text-white transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                                                        <x-icon name="download" class="h-4 w-4" />
                                                        Download
                                                    </a>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </section>
                            @endif
                        </div>
                    </div>

                    @if ($application->review_note)
                        <section class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <h3 class="text-sm font-bold text-amber-900">Review Note</h3>
                            <p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900/90">{{ $application->review_note }}</p>
                        </section>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center shadow-sm">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#dff2e5] text-[#08723d]">
                        <x-icon name="file-text" class="h-6 w-6" />
                    </span>
                    <h2 class="mt-3 text-base font-semibold text-slate-900">No applications yet</h2>
                    <p class="mt-2 text-sm text-slate-600">Your role applications and their review status will appear here.</p>
                    <a href="{{ route('role-applications.create') }}"
                        class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-[#08723d] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#075d34] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#08723d] focus-visible:ring-offset-2">
                        <x-icon name="plus" class="h-4 w-4" />
                        Apply for a Role
                    </a>
                </div>
            @endforelse

            @if ($applications->hasPages())
                <div class="pt-2">{{ $applications->links('vendor.pagination.default') }}</div>
            @endif
        </div>
    </section>
@endsection
